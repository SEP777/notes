<?php

namespace App\Support;

use Closure;
use DOMDocument;
use DOMXPath;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Throwable;

/**
 * Title and description of a web page, for a link pasted into a note –
 * and files Claude puts into a note from a link (download()).
 *
 * The server fetches a URL a user typed, so it must never reach internal
 * hosts (SSRF): only http(s), every hop of a redirect is checked, the host
 * must resolve to public addresses only, and the connection is pinned to
 * the checked address (no DNS rebinding). Small timeouts, at most 512 KB (files: the given limit).
 */
class LinkPreview
{
    private const MAX_BYTES = 524_288;

    private const MAX_REDIRECTS = 3;

    /** @param  (Closure(string): list<string>)|null  $resolve  host → IP addresses (tests) */
    public function __construct(private readonly ?Closure $resolve = null) {}

    /** @return array{title: string|null, description: string|null}|null */
    public function fetch(string $url): ?array
    {
        $response = $this->open($url, 'text/html', 5);
        if ($response === null || ! str_contains(strtolower($response->header('Content-Type')), 'html')) {
            return null;
        }
        $html = $this->read($response, self::MAX_BYTES);

        return $this->parse(substr($html, 0, self::MAX_BYTES), $response->header('Content-Type'));
    }

    /**
     * A file from the web (Claude puts it into a note) – same SSRF checks as
     * the preview. Null if unreachable or larger than $maxBytes.
     *
     * @return array{body: string, name: string}|null
     */
    public function download(string $url, int $maxBytes): ?array
    {
        $response = $this->open($url, '*/*', 20, $final);
        if ($response === null) {
            return null;
        }
        $body = $this->read($response, $maxBytes + 1);
        if (strlen($body) > $maxBytes) {
            return null;
        }

        return ['body' => $body, 'name' => rawurldecode(basename((string) parse_url($final, PHP_URL_PATH)))];
    }

    /** Follows redirects, each hop checked and pinned; the final 2xx response. */
    private function open(string $url, string $accept, int $timeout, ?string &$final = null): ?Response
    {
        for ($hop = 0; $hop <= self::MAX_REDIRECTS; $hop++) {
            $parts = parse_url($url);
            $scheme = strtolower($parts['scheme'] ?? '');
            $host = strtolower(trim($parts['host'] ?? '', '[]'));
            if (! in_array($scheme, ['http', 'https'], true) || $host === '' || isset($parts['user'])) {
                return null;
            }
            $port = $parts['port'] ?? ($scheme === 'https' ? 443 : 80);
            $ip = $this->publicAddress($host);
            if ($ip === null) {
                return null;
            }

            try {
                $response = Http::timeout($timeout)->connectTimeout(3)
                    ->withHeaders(['User-Agent' => 'NotesLinkPreview/1.0', 'Accept' => $accept])
                    ->withOptions([
                        'allow_redirects' => false,
                        'stream' => true,
                        'curl' => [CURLOPT_RESOLVE => [$host.':'.$port.':'.(str_contains($ip, ':') ? "[{$ip}]" : $ip)]],
                    ])
                    ->get($url);
            } catch (Throwable) {
                return null;
            }

            if ($response->redirect()) {
                $location = $response->header('Location');
                if ($location === '') {
                    return null;
                }
                $url = $this->absolute($location, $scheme, $host, $parts['port'] ?? null);

                continue;
            }
            $final = $url;

            return $response->successful() ? $response : null;
        }

        return null;
    }

    private function read(Response $response, int $limit): string
    {
        $body = $response->toPsrResponse()->getBody();
        $data = '';
        while (! $body->eof() && strlen($data) < $limit) {
            $data .= $body->read(65_536);
        }

        return $data;
    }

    /** @return array{title: string|null, description: string|null}|null */
    public function parse(string $html, string $contentType = ''): ?array
    {
        if (preg_match('/charset=["\']?([\w-]+)/i', $contentType, $m) && strtolower($m[1]) !== 'utf-8') {
            try {
                $html = mb_convert_encoding($html, 'UTF-8', $m[1]);
            } catch (Throwable) {
                // Unknown charset: keep the bytes, the parser copes.
            }
        }

        $dom = new DOMDocument;
        $previous = libxml_use_internal_errors(true);
        $dom->loadHTML('<?xml encoding="UTF-8">'.$html, LIBXML_NONET);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);
        $xpath = new DOMXPath($dom);

        $meta = function (string $query) use ($xpath): ?string {
            $nodes = $xpath->query($query);
            $node = $nodes === false ? null : $nodes->item(0);

            return $node ? $this->clean($node->nodeValue ?? '') : null;
        };

        $title = $meta('//meta[@property="og:title"]/@content')
            ?? $meta('//title');
        $description = $meta('//meta[@property="og:description"]/@content')
            ?? $meta('//meta[@name="description"]/@content');

        if ($title === null && $description === null) {
            return null;
        }

        return [
            'title' => $title !== null ? mb_substr($title, 0, 255) : null,
            'description' => $description !== null ? mb_substr($description, 0, 500) : null,
        ];
    }

    /** The host's address if it and every other address it has are public. */
    private function publicAddress(string $host): ?string
    {
        if ($host === 'localhost' || str_ends_with($host, '.localhost')) {
            return null;
        }
        $ips = filter_var($host, FILTER_VALIDATE_IP) ? [$host] : $this->resolve($host);
        if ($ips === []) {
            return null;
        }
        foreach ($ips as $ip) {
            // GLOBAL_RANGE also rejects ::ffff:127.0.0.1 and 100.64.0.0/10, which the other two flags let through.
            if (! filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_GLOBAL_RANGE | FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
                return null;
            }
        }

        return $ips[0];
    }

    /** @return list<string> */
    private function resolve(string $host): array
    {
        if ($this->resolve) {
            return ($this->resolve)($host);
        }
        $records = @dns_get_record($host, DNS_A | DNS_AAAA) ?: [];

        return array_values(array_filter(array_map(
            fn (array $r) => $r['ip'] ?? $r['ipv6'] ?? null,
            $records,
        )));
    }

    private function absolute(string $location, string $scheme, string $host, ?int $port): string
    {
        if (preg_match('#^https?://#i', $location)) {
            return $location;
        }
        $origin = $scheme.'://'.$host.($port ? ':'.$port : '');

        return str_starts_with($location, '/') ? $origin.$location : $origin.'/'.$location;
    }

    private function clean(string $text): ?string
    {
        $text = trim((string) preg_replace('/\s+/u', ' ', html_entity_decode($text, ENT_QUOTES | ENT_HTML5, 'UTF-8')));

        return $text === '' ? null : $text;
    }
}
