# Graph Report - notes  (2026-12-01)

## Corpus Check
- 433 files · ~103,436 words
- Verdict: corpus is large enough that graph structure adds value.
- Unclassified: 31 file(s) not represented in the graph (top: (none) 17, .service 4, .conf 2)

## Summary
- 2743 nodes · 5520 edges · 171 communities (110 shown, 61 thin omitted)
- Extraction: 97% EXTRACTED · 3% INFERRED · 0% AMBIGUOUS · INFERRED: 193 edges (avg confidence: 0.87)
- Token cost: 0 input · 0 output

## Graph Freshness
- Built from commit: `3fd92b1c`
- Run `git rev-parse HEAD` and compare to check if the graph is stale.
- Run `graphify update .` after code changes (no API cost).

## Community Hubs (Navigation)
- Folder
- ParseVoiceCommand
- Board
- reka-ui
- Illuminate\Foundation\Http\FormRequest
- Login.vue
- vue
- SystemTest.php
- @vueuse/core
- GalaxyView.vue
- Edit.vue
- Illuminate\Contracts\JsonSchema\JsonSchema
- EditorToolbar.vue
- VoiceCommand.vue
- useAppearance.ts
- dialog/index.ts
- boards/Show.vue
- NotesKnowledge
- FolderDialog.vue
- SelectContent.vue
- Inertia\Response
- @lucide/vue
- BoardController.php
- NoteHtml
- ServerTasks
- vite.config.ts
- Sidebar.vue
- boardRouting.ts
- notes/Index.vue
- TwoFactorSetupModal.vue
- Illuminate\Http\RedirectResponse
- dependencies
- Connector.vue
- Note
- User
- NotesServer.php
- with
- PasswordResetTest
- package.json
- InputOTPSlot.vue
- transfer/Index.vue
- Notes auf den Server bringen
- compilerOptions
- ImportNotes.php
- types/index.ts
- FolderTree.vue
- @inertiajs/vue3
- Illuminate\Database\Eloquent\Factories\Factory
- SidebarProvider.vue
- AppServiceProvider.php
- Laravel\Fortify\Features
- AppSidebar.vue
- VoiceWriteTest.php
- GalaxyScene
- now
- TestCase
- ParagraphReorder.vue
- App\Mcp\Tools\ShowInApp
- Illuminate\Support\Str
- dragMove.ts
- bootstrap/app.php
- galaxyScene.ts
- Inertia\Response
- global.d.ts
- aliases
- App\Http\Controllers\Controller
- Illuminate\Database\Schema\Blueprint
- Security.vue
- PerformVoiceAction
- NotesServerTest.php
- System.vue
- WriteToolsTest.php
- Sprachbefehle
- TooltipContent.vue
- Notizen schreiben
- Claude verbinden
- scripts
- AuthenticationTest
- NoteList.vue
- UserInfo.vue
- Pinwände
- composer.json
- require-dev
- updates
- devDependencies
- ProfileUpdateTest
- noteEditor.ts
- Erste Schritte
- ConnectorTest.php
- FolderDialog.vue
- require
- Galaxie
- Konto und Sicherheit
- Ordner
- Illuminate\Database\Migrations\Migration
- gridPath
- Collapsible.vue
- SidebarMenuSkeleton.vue
- linkPreview.ts
- galaxy/Index.vue
- 0001_01_01_000000_create_users_table.php
- Administration
- config
- scripts
- sendJson
- 0001_01_01_000002_create_jobs_table.php
- save
- 2026_12_06_000001_add_claude_permissions_and_remote_commands.php
- install-server.sh
- psr-4
- laravel
- 0001_01_01_000001_create_cache_table.php
- Illuminate\Support\Facades\Schema
- 2025_08_14_170933_add_two_factor_columns_to_users_table.php
- 2026_11_27_000001_add_is_admin_to_users_table.php
- 2026_11_30_000001_create_folders_and_notes_tables.php
- 2026_12_01_000001_add_custom_title_to_notes_table.php
- 2026_12_04_000001_create_oauth_auth_codes_table.php
- 2026_12_04_000002_create_oauth_access_tokens_table.php
- 2026_12_04_000004_create_oauth_clients_table.php
- choose
- 2026_12_05_000001_add_theme_to_users_table.php
- DatabaseSeeder.php
- useCurrentUrl.ts
- clsx
- pnpm-workspace.yaml
- Button.vue
- Illuminate\Database\Migrations\Migration
- Import & Export
- Verschieben und Ordnen
- Suchen
- Laravel\Fortify\Features
- PasswordResetTest
- PerformVoiceAction.php
- SecurityTest
- .line
- 2026_12_08_000001_add_galaxy_board.php
- QuickNote.vue
- @inertiajs/vue3
- Illuminate\Database\Eloquent\Relations\BelongsTo

## God Nodes (most connected - your core abstractions)
1. `vue` - 141 edges
2. `User` - 114 edges
3. `cn()` - 94 edges
4. `reka-ui` - 78 edges
5. `@inertiajs/vue3` - 59 edges
6. `@lucide/vue` - 55 edges
7. `Folder` - 48 edges
8. `@vueuse/core` - 46 edges
9. `Board` - 44 edges
10. `Note` - 41 edges

## Surprising Connections (you probably didn't know these)
- `Regeln` --references--> `NotesFormat`  [INFERRED]
  CLAUDE.md → app/Actions/Transfer/NotesFormat.php
- `Regeln` --references--> `GalaxyController`  [INFERRED]
  CLAUDE.md → app/Http/Controllers/GalaxyController.php
- `Regeln` --references--> `SaveFolder`  [INFERRED]
  CLAUDE.md → app/Actions/Folders/SaveFolder.php
- `Regeln` --references--> `PerformVoiceAction`  [INFERRED]
  CLAUDE.md → app/Actions/Remote/PerformVoiceAction.php
- `Regeln` --references--> `RemoteControl`  [INFERRED]
  CLAUDE.md → app/Actions/Remote/RemoteControl.php

## Import Cycles
- 2-file cycle: `resources/js/components/ui/badge/Badge.vue -> resources/js/components/ui/badge/index.ts -> resources/js/components/ui/badge/Badge.vue`
- 2-file cycle: `resources/js/components/ui/alert/Alert.vue -> resources/js/components/ui/alert/index.ts -> resources/js/components/ui/alert/Alert.vue`
- 2-file cycle: `resources/js/components/ui/button/Button.vue -> resources/js/components/ui/button/index.ts -> resources/js/components/ui/button/Button.vue`
- 3-file cycle: `resources/js/components/ui/sidebar/SidebarMenuButton.vue -> resources/js/components/ui/sidebar/SidebarMenuButtonChild.vue -> resources/js/components/ui/sidebar/index.ts -> resources/js/components/ui/sidebar/SidebarMenuButton.vue`

## Communities (171 total, 61 thin omitted)

### Community 0 - "Folder"
Cohesion: 0.10
Nodes (12): {closure#1}(), DeleteFolder, SaveFolder, {closure#1}(), WrapInNewFolder, {closure#2}(), {closure#3}(), FolderController (+4 more)

### Community 1 - "ParseVoiceCommand"
Cohesion: 0.06
Nodes (25): {closure#1}(), {closure#2}(), {closure#5}(), {closure#6}(), {closure#7}(), ParseVoiceCommand, NotesFormat, Arbeitsweise (+17 more)

### Community 2 - "Board"
Cohesion: 0.18
Nodes (7): {closure#5}(), {closure#1}(), BoardController, {closure#1}(), Board, BoardPolicy, {closure#26}()

### Community 3 - "reka-ui"
Cohesion: 0.05
Nodes (36): reka-ui, props, delegatedProps, props, props, emits, forwarded, props (+28 more)

### Community 4 - "Illuminate\Foundation\Http\FormRequest"
Cohesion: 0.09
Nodes (8): CreateNewUser, ResetUserPassword, PasswordValidationRules, NoteRequest, WrapFolderRequest, PasswordUpdateRequest, ProfileDeleteRequest, TwoFactorAuthenticationRequest

### Community 5 - "Login.vue"
Cohesion: 0.06
Nodes (22): emit, name, { register, isLoading, error, isSupported }, showForm, Props, props, { verify, isLoading, error, isSupported }, inputRef (+14 more)

### Community 6 - "vue"
Cohesion: 0.04
Nodes (53): vue, props, props, props, alertVariants, AlertVariants, props, props (+45 more)

### Community 7 - "SystemTest.php"
Cohesion: 0.11
Nodes (3): {closure#5}(), {closure#12}(), {closure#14}()

### Community 8 - "@vueuse/core"
Cohesion: 0.05
Nodes (35): class-variance-authority, @vueuse/core, delegatedProps, props, badgeVariants, BadgeVariants, delegatedProps, props (+27 more)

### Community 9 - "GalaxyView.vue"
Cohesion: 0.05
Nodes (34): autoRotate, bornAfter(), card, collapsed, container, dayLabel(), failed, firstDay (+26 more)

### Community 10 - "Edit.vue"
Cohesion: 0.06
Nodes (30): editorText(), cleanTitle(), firstLine(), boardHref, body, confirmDelete, deleting, extensions (+22 more)

### Community 11 - "Illuminate\Contracts\JsonSchema\JsonSchema"
Cohesion: 0.15
Nodes (8): CreateNote, GetBoard, GetNote, {closure#1}(), ListBoards, ListFolders, ListNotes, SearchNotes

### Community 12 - "EditorToolbar.vue"
Cohesion: 0.07
Nodes (27): copySelection(), cursorPlaced, dictating, emit, formatButtons, formatOpen, insertDictated(), justCopied (+19 more)

### Community 13 - "VoiceCommand.vue"
Cohesion: 0.06
Nodes (56): busy, cancel(), canListen, Choice, choices, choose(), close(), collapse() (+48 more)

### Community 14 - "useAppearance.ts"
Cohesion: 0.11
Nodes (25): { appearance, updateAppearance }, tabs, appearance, getStoredAppearance(), handleSystemThemeChange(), initializeTheme(), LIGHT_ONLY_THEMES, mediaQuery() (+17 more)

### Community 15 - "dialog/index.ts"
Cohesion: 0.06
Nodes (23): emits, forwarded, props, props, delegatedProps, emits, forwarded, props (+15 more)

### Community 16 - "boards/Show.vue"
Cohesion: 0.07
Nodes (33): backHref, BoardLink, bringToFront(), byId, Card, cards, clampScale(), computeRoutes() (+25 more)

### Community 18 - "FolderDialog.vue"
Cohesion: 0.10
Nodes (18): formAction, open, props, emit, open, passwordInput, choose(), emit (+10 more)

### Community 19 - "SelectContent.vue"
Cohesion: 0.06
Nodes (19): emits, forwarded, props, delegatedProps, emits, forwarded, props, props (+11 more)

### Community 20 - "Inertia\Response"
Cohesion: 0.10
Nodes (9): BoardList, {closure#1}(), {closure#2}(), {closure#3}(), {closure#1}(), {closure#4}(), {closure#5}(), {closure#6}() (+1 more)

### Community 21 - "@lucide/vue"
Cohesion: 0.07
Nodes (21): @lucide/vue, delegatedProps, emits, forwarded, props, delegatedProps, emits, forwarded (+13 more)

### Community 22 - "BoardController.php"
Cohesion: 0.15
Nodes (13): {closure#3}(), {closure#4}(), {closure#6}(), {closure#7}(), {closure#8}(), {closure#9}(), {closure#1}(), {closure#2}() (+5 more)

### Community 23 - "NoteHtml"
Cohesion: 0.06
Nodes (25): {closure#1}(), {closure#1}(), LinkPreview, NoteHtml, {closure#2}(), Galaxie, Grundlagen, Komfort (+17 more)

### Community 24 - "ServerTasks"
Cohesion: 0.15
Nodes (4): SystemController, ServerTasks, {closure#1}(), GET /()

### Community 25 - "vite.config.ts"
Cohesion: 0.15
Nodes (12): @inertiajs/vite@^3.0.0, laravel-vite-plugin@^3.0.0, @laravel/vite-plugin-wayfinder@^0.1.3, @tailwindcss/vite@^4.1.11, vite-plus@1.4.0, @vitejs/plugin-vue@^6.0.0, @inertiajs/vite, laravel-vite-plugin (+4 more)

### Community 26 - "Sidebar.vue"
Cohesion: 0.06
Nodes (22): emits, forwarded, props, props, delegatedProps, emits, forwarded, props (+14 more)

### Community 27 - "boardRouting.ts"
Cohesion: 0.13
Nodes (25): anchor(), Bezier, bezierAt(), catmullRom(), center(), densify(), hits(), inflate() (+17 more)

### Community 28 - "notes/Index.vue"
Cohesion: 0.07
Nodes (18): backDropKey, backHref, backLabel, boardDialog, confirmDelete, creating, deleting, folderDialog (+10 more)

### Community 30 - "TwoFactorSetupModal.vue"
Cohesion: 0.07
Nodes (16): Props, props, uniqueErrors, code, { copy, copied }, isOpen, modalConfig, pinInputContainerRef (+8 more)

### Community 32 - "Illuminate\Http\RedirectResponse"
Cohesion: 0.09
Nodes (5): ConnectorController, ProfileController, ThemeController, BoardRequest, Themes

### Community 33 - "dependencies"
Cohesion: 0.07
Nodes (29): dependencies, class-variance-authority@^0.7.1, @fontsource/instrument-sans@^5.3.0, @fontsource-variable/bricolage-grotesque@^5.3.0, @inertiajs/vue3@^3.0.0, @laravel/passkeys@^0.2.0, @lucide/vue@^1.17.0, reka-ui@^2.9.8 (+21 more)

### Community 34 - "Connector.vue"
Cohesion: 0.08
Nodes (9): Props, { isCurrentOrParentUrl }, sidebarNavItems, App, busy, copied, disconnecting, props (+1 more)

### Community 35 - "Note"
Cohesion: 0.21
Nodes (4): Note, NotePolicy, {closure#1}(), {closure#2}()

### Community 36 - "User"
Cohesion: 0.13
Nodes (3): RemoteControl, {closure#1}(), User

### Community 37 - "NotesServer.php"
Cohesion: 0.12
Nodes (6): NotesServer, CreateFolder, DeleteNote, UpdateFolder, UpdateNote, WriteTool

### Community 38 - "with"
Cohesion: 0.10
Nodes (20): runs-on, steps, jobs, ci, name, on, pull_request, push (+12 more)

### Community 40 - "package.json"
Cohesion: 0.13
Nodes (20): optionalDependencies, @laravel/multiplex@^0.4.1, lightningcss-linux-x64-gnu@^1.29.1, lightningcss-win32-x64-msvc@^1.29.1, @rollup/rollup-linux-x64-gnu@4.9.5, @rollup/rollup-win32-x64-msvc@4.9.5, @tailwindcss/oxide-linux-x64-gnu@^4.0.1, @tailwindcss/oxide-win32-x64-msvc@^4.0.1 (+12 more)

### Community 41 - "InputOTPSlot.vue"
Cohesion: 0.11
Nodes (14): delegatedProps, emits, forwarded, props, delegatedProps, forwarded, props, forwarded (+6 more)

### Community 42 - "transfer/Index.vue"
Cohesion: 0.15
Nodes (10): tree, options, buildFolderTree(), flattenFolderTree(), exportUrl, fileInput, folderOptions, form (+2 more)

### Community 43 - "Notes auf den Server bringen"
Cohesion: 0.11
Nodes (16): 1. DNS, 2. Installationsskript auf den Server kopieren und starten, 3. Konto anlegen, Claude-Connector, Einmalig: Installation, Mikrofon für Sprachbefehle, Notes auf den Server bringen, PHP nach dem Update neu laden (einmalig nachziehen) (+8 more)

### Community 44 - "compilerOptions"
Cohesion: 0.10
Nodes (20): compilerOptions, allowJs, esModuleInterop, forceConsistentCasingInFileNames, isolatedModules, jsx, jsxImportSource, lib (+12 more)

### Community 46 - "types/index.ts"
Cohesion: 0.09
Nodes (10): className, Props, props, Props, Props, Props, { breadcrumbs = [] }, BreadcrumbItem (+2 more)

### Community 47 - "FolderTree.vue"
Cohesion: 0.14
Nodes (10): props, style, blockers(), expanded, page, props, descendantIds(), folderDropBlockers() (+2 more)

### Community 48 - "@inertiajs/vue3"
Cohesion: 0.09
Nodes (13): { hasSetupData, clearTwoFactorAuthData }, Props, showSetupModal, isRecoveryCodesVisible, recoveryCodeSectionRef, { recoveryCodesList, fetchRecoveryCodes, errors }, errors, hasSetupData (+5 more)

### Community 49 - "Illuminate\Database\Eloquent\Factories\Factory"
Cohesion: 0.10
Nodes (4): BoardFactory, FolderFactory, NoteFactory, UserFactory

### Community 50 - "SidebarProvider.vue"
Cohesion: 0.15
Nodes (16): stop, emits, isMobile, open, openMobile, props, setOpen(), setOpenMobile() (+8 more)

### Community 51 - "AppServiceProvider.php"
Cohesion: 0.14
Nodes (4): AppServiceProvider, {closure#1}(), {closure#2}(), FortifyServiceProvider

### Community 53 - "AppSidebar.vue"
Cohesion: 0.09
Nodes (12): activeId, activePath, isAdmin, { isCurrentUrl, isCurrentOrParentUrl }, page, { setOpenMobile }, showFolderDialog, Props (+4 more)

### Community 54 - "VoiceWriteTest.php"
Cohesion: 0.32
Nodes (15): {closure#1}(), {closure#10}(), {closure#11}(), {closure#12}(), {closure#13}(), {closure#2}(), {closure#3}(), {closure#4}() (+7 more)

### Community 57 - "now"
Cohesion: 0.14
Nodes (5): {closure#2}(), {closure#1}(), {closure#2}(), EmailVerificationTest, {closure#1}()

### Community 58 - "TestCase"
Cohesion: 0.26
Nodes (4): {closure#1}(), PasswordConfirmationTest, ExampleTest, TestCase

### Community 59 - "ParagraphReorder.vue"
Cohesion: 0.15
Nodes (15): autoScroll(), changed, draggingKey, emit, { groups, gaps }, Item, items, list (+7 more)

### Community 62 - "dragMove.ts"
Cohesion: 0.16
Nodes (15): onKey(), attach(), cancelPress(), autoScroll(), begin(), DragElement, DragSource, findTarget() (+7 more)

### Community 63 - "bootstrap/app.php"
Cohesion: 0.07
Nodes (17): RemoteController, EnsureAdmin, HandleAppearance, {closure#2}(), HandleInertiaRequests, IntendedRedirect, {closure#1}(), {closure#10}() (+9 more)

### Community 64 - "galaxyScene.ts"
Cohesion: 0.16
Nodes (12): ageGlow(), buildLayout(), FolderNode, GalaxyLayout, NoteNode, RING_GAP, savedGalaxyView, seeded() (+4 more)

### Community 65 - "Inertia\Response"
Cohesion: 0.08
Nodes (8): LoadHandbook, ExportNotes, Controller, GalaxyController, HelpController, {closure#1}(), SecurityController, TransferController

### Community 66 - "global.d.ts"
Cohesion: 0.13
Nodes (14): @inertiajs/core, InertiaConfig, vite/client, ImportMeta, ImportMetaEnv, vue, ComponentCustomProperties, GlobalDirectives (+6 more)

### Community 67 - "aliases"
Cohesion: 0.12
Nodes (15): aliases, components, composables, lib, ui, utils, iconLibrary, $schema (+7 more)

### Community 69 - "Illuminate\Database\Schema\Blueprint"
Cohesion: 0.20
Nodes (7): {closure#1}(), {closure#3}(), {closure#5}(), {closure#6}(), {closure#1}(), {closure#2}(), {closure#3}()

### Community 70 - "Security.vue"
Cohesion: 0.13
Nodes (7): Props, Props, props, Auth, Passkey, TwoFactorConfigContent, User

### Community 72 - "NotesServerTest.php"
Cohesion: 0.19
Nodes (7): audiNotes(), {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), {closure#6}()

### Community 73 - "System.vue"
Cohesion: 0.12
Nodes (8): busy, data, Payload, percent, props, savingRegistration, stateLabel, UpdateStatus

### Community 74 - "WriteToolsTest.php"
Cohesion: 0.26
Nodes (8): DeleteFolder, {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), {closure#6}(), {closure#7}(), writer()

### Community 75 - "Sprachbefehle"
Cohesion: 0.17
Nodes (11): Anlegen, schreiben und ändern, Auch über Claude, Datenschutz, Diktieren in einer Notiz, Gut zu wissen, Mehrere Befehle in einem Satz, Nur in der Galaxie, So geht's (+3 more)

### Community 76 - "TooltipContent.vue"
Cohesion: 0.14
Nodes (9): emits, forwarded, props, delegatedProps, emits, forwarded, props, props (+1 more)

### Community 77 - "Notizen schreiben"
Cohesion: 0.14
Nodes (13): Absätze umsortieren, Anheften, Automatisches Speichern, Formatieren, Links mit Vorschau, Notizen schreiben, Schnellnotiz (Eingang), Text (+5 more)

### Community 78 - "Claude verbinden"
Cohesion: 0.22
Nodes (8): Claude verbinden, Die Werkzeuge im Überblick, Einrichten, In der offenen App zeigen, Sicherheit, Verbindung trennen, Was Claude darf, Ändern und Löschen erlauben

### Community 79 - "scripts"
Cohesion: 0.15
Nodes (13): scripts, ci:check, dev, lint, lint:check, post-autoload-dump, post-create-project-cmd, post-root-package-install (+5 more)

### Community 82 - "NoteList.vue"
Cohesion: 0.29
Nodes (7): formatListDate(), formatLongDate(), long, short, startOfDay(), time, weekday

### Community 83 - "UserInfo.vue"
Cohesion: 0.19
Nodes (8): { getInitials }, Props, props, showAvatar, getInitial(), getInitials(), useInitials(), UseInitialsReturn

### Community 84 - "Pinwände"
Cohesion: 0.20
Nodes (9): Anlegen, Bewegen und Zoomen, Die Galaxie-Pinwand, Karten, Notiz von der Pinwand öffnen, Pinwände, Umbenennen und löschen, Verbinden (+1 more)

### Community 85 - "composer.json"
Cohesion: 0.17
Nodes (11): autoload-dev, psr-4, description, keywords, license, minimum-stability, name, prefer-stable (+3 more)

### Community 86 - "require-dev"
Cohesion: 0.17
Nodes (12): require-dev, fakerphp/faker, larastan/larastan, laravel/pail, laravel/pao, laravel/pint, laravel/sail, mockery/mockery (+4 more)

### Community 87 - "updates"
Cohesion: 0.17
Nodes (11): default-days, patterns, github-actions, interval, updates, cooldown, directory, groups (+3 more)

### Community 88 - "devDependencies"
Cohesion: 0.15
Nodes (13): devDependencies, concurrently@^10.0.3, @types/node@^22.13.5, @types/three@0.187.0, typescript@^5.2.2, vite@npm:@voidzero-dev/vite-plus-core@1.4.0, vue-tsc@^3.3.13, concurrently (+5 more)

### Community 90 - "noteEditor.ts"
Cohesion: 0.25
Nodes (10): @tiptap/core@3.33.1, @tiptap/core, isBlankNode(), noteExtensions(), paragraphAround(), paragraphGroups(), ParagraphMarks, Range (+2 more)

### Community 91 - "Erste Schritte"
Cohesion: 0.29
Nodes (6): Als App auf den Home-Bildschirm, Anmelden, Die erste Notiz, Die Seitenleiste, Die Startseite, Erste Schritte

### Community 92 - "ConnectorTest.php"
Cohesion: 0.23
Nodes (4): {closure#1}(), {closure#3}(), {closure#5}(), connectedClient()

### Community 93 - "FolderDialog.vue"
Cohesion: 0.25
Nodes (9): color, customColor, formAction, open, props, title, DEFAULT_FOLDER_COLOR, FOLDER_COLORS (+1 more)

### Community 94 - "require"
Cohesion: 0.20
Nodes (10): require, inertiajs/inertia-laravel, laravel/chisel, laravel/fortify, laravel/framework, laravel/mcp, laravel/passport, laravel/tinker (+2 more)

### Community 95 - "Galaxie"
Cohesion: 0.20
Nodes (9): Antippen, Bewegen und zoomen, Galaxie, Ordner zuklappen, Per Sprache oder über Claude, Suchen, Verbundene Notizen, Was du siehst (+1 more)

### Community 96 - "Konto und Sicherheit"
Cohesion: 0.29
Nodes (6): Claude verbinden, Darstellung, Datenschutz, Konto und Sicherheit, Profil, Sicherheit

### Community 97 - "Ordner"
Cohesion: 0.29
Nodes (6): Anlegen, Löschen, Name und Farbe, Ordner, Unterordner, Zählung

### Community 100 - "Collapsible.vue"
Cohesion: 0.22
Nodes (5): emits, forwarded, props, props, props

### Community 101 - "SidebarMenuSkeleton.vue"
Cohesion: 0.25
Nodes (4): props, width, props, SkeletonProps

### Community 102 - "linkPreview.ts"
Cohesion: 0.29
Nodes (6): fetchLinkPreview(), firstUrl(), LinkPreview, loneUrl(), addLinkPreview(), editor

### Community 103 - "galaxy/Index.vue"
Cohesion: 0.29
Nodes (5): GalaxyFolder, GalaxyNote, onAppCommand(), props, version

### Community 104 - "0001_01_01_000000_create_users_table.php"
Cohesion: 0.33
Nodes (3): {closure#1}(), {closure#2}(), {closure#3}()

### Community 105 - "Administration"
Cohesion: 0.33
Nodes (5): Admin-Rechte und Registrierung, Administration, Backups, Claude-Connector auf dem Server, Updates per Knopfdruck

### Community 106 - "config"
Cohesion: 0.29
Nodes (7): pestphp/pest-plugin, php-http/discovery, config, allow-plugins, optimize-autoloader, preferred-install, sort-packages

### Community 107 - "scripts"
Cohesion: 0.29
Nodes (7): scripts, build, build:ssr, check, check:fix, dev, types:check

### Community 108 - "sendJson"
Cohesion: 0.22
Nodes (10): sendJson(), xsrfToken(), connect(), finishGesture(), onPointerDown(), onPointerUp(), openNote(), pinchStart() (+2 more)

### Community 109 - "0001_01_01_000002_create_jobs_table.php"
Cohesion: 0.33
Nodes (3): {closure#1}(), {closure#2}(), {closure#3}()

### Community 110 - "save"
Cohesion: 0.27
Nodes (10): vue-sonner@^2.0.0, vue-sonner, dirty(), moveTo(), onBeforeUnload(), onHidden(), save(), schedule() (+2 more)

### Community 111 - "2026_12_06_000001_add_claude_permissions_and_remote_commands.php"
Cohesion: 0.33
Nodes (3): {closure#1}(), {closure#2}(), {closure#3}()

### Community 112 - "install-server.sh"
Cohesion: 0.60
Nodes (5): as_app(), die(), say(), install-server.sh script, warn()

### Community 113 - "psr-4"
Cohesion: 0.40
Nodes (5): autoload, psr-4, App\\, Database\\Factories\\, Database\\Seeders\\

### Community 114 - "laravel"
Cohesion: 0.40
Nodes (5): extra, laravel, post-create-project, dont-discover, installer

### Community 125 - "choose"
Cohesion: 0.22
Nodes (9): choose(), expandTo(), jump(), onFullscreenKey(), onPointerUp(), overview(), setFullscreen(), stopCommands (+1 more)

### Community 128 - "useCurrentUrl.ts"
Cohesion: 0.33
Nodes (8): currentUrlReactive, page, useCurrentUrl(), isCurrentOrParentUrl(), isCurrentUrl(), whenCurrentUrl(), UseCurrentUrlReturn, toUrl()

### Community 130 - "clsx"
Cohesion: 0.33
Nodes (4): clsx@^2.1.1, @tiptap/pm@3.33.1, clsx, @tiptap/pm

### Community 134 - "Button.vue"
Cohesion: 0.53
Nodes (4): Props, props, buttonVariants, ButtonVariants

### Community 156 - "Import & Export"
Cohesion: 0.40
Nodes (4): Dateiformat, Exportieren, Import & Export, Importieren

### Community 157 - "Verschieben und Ordnen"
Cohesion: 0.40
Nodes (4): Drag & Drop, Verschieben-Dialog, Verschieben und Ordnen, Überordner erstellen

### Community 159 - "Laravel\Fortify\Features"
Cohesion: 0.33
Nodes (3): {closure#1}(), {closure#1}(), {closure#2}()

### Community 165 - ".line"
Cohesion: 0.40
Nodes (3): {closure#4}(), {closure#1}(), {closure#2}()

### Community 166 - "2026_12_08_000001_add_galaxy_board.php"
Cohesion: 0.40
Nodes (3): {closure#1}(), {closure#2}(), up()

### Community 169 - "QuickNote.vue"
Cohesion: 0.29
Nodes (4): creating, HIDDEN_ON, page, visible

### Community 170 - "@inertiajs/vue3"
Cohesion: 0.09
Nodes (14): @inertiajs/vue3, Props, Props, page, { title = '', description = '' }, initializeFlashToast(), Chapter, props (+6 more)

### Community 175 - "Illuminate\Database\Eloquent\Relations\BelongsTo"
Cohesion: 0.12
Nodes (4): {closure#1}(), BoardLink, BoardNote, RemoteCommand

## Knowledge Gaps
- **61 thin communities (<3 nodes) omitted from report** — run `graphify query` to explore isolated nodes.

## Suggested Questions
_Questions this graph is uniquely positioned to answer:_

- **Why does `Regeln` connect `ParseVoiceCommand` to `Folder`, `Board`, `SystemTest.php`, `VoiceCommand.vue`, `NotesKnowledge`, `NoteHtml`, `ServerTasks`, `Illuminate\Http\RedirectResponse`, `Note`, `User`, `NotesServer.php`, `GalaxyScene`, `ParagraphReorder.vue`, `galaxyScene.ts`, `Inertia\Response`, `App\Http\Controllers\Controller`, `PerformVoiceAction`, `noteEditor.ts`, `galaxy/Index.vue`?**
  _High betweenness centrality (0.419) - this node is a cross-community bridge._
- **Should `Folder` be split into smaller, more focused modules?**
  _Cohesion score 0.09634146341463415 - nodes in this community are weakly interconnected._
- **Why does `vue` connect `vue` to `useCurrentUrl.ts`, `reka-ui`, `Login.vue`, `Button.vue`, `@vueuse/core`, `GalaxyView.vue`, `Edit.vue`, `EditorToolbar.vue`, `VoiceCommand.vue`, `useAppearance.ts`, `dialog/index.ts`, `boards/Show.vue`, `FolderDialog.vue`, `SelectContent.vue`, `@lucide/vue`, `Sidebar.vue`, `notes/Index.vue`, `TwoFactorSetupModal.vue`, `dependencies`, `Connector.vue`, `package.json`, `QuickNote.vue`, `@inertiajs/vue3`, `InputOTPSlot.vue`, `transfer/Index.vue`, `types/index.ts`, `FolderTree.vue`, `@inertiajs/vue3`, `SidebarProvider.vue`, `AppSidebar.vue`, `ParagraphReorder.vue`, `dragMove.ts`, `global.d.ts`, `System.vue`, `TooltipContent.vue`, `UserInfo.vue`, `FolderDialog.vue`, `SidebarMenuSkeleton.vue`, `galaxy/Index.vue`?**
  _High betweenness centrality (0.193) - this node is a cross-community bridge._
- **Should `ParseVoiceCommand` be split into smaller, more focused modules?**
  _Cohesion score 0.05809979494190021 - nodes in this community are weakly interconnected._
- **Why does `User` connect `User` to `Folder`, `ParseVoiceCommand`, `Board`, `ThemeTest.php`, `Illuminate\Foundation\Http\FormRequest`, `PasswordResetTest.php`, `Illuminate\Contracts\JsonSchema\JsonSchema`, `NotesKnowledge`, `BoardController.php`, `BoardTest.php`, `Laravel\Fortify\Features`, `GalaxyTest.php`, `NoteTest.php`, `PerformVoiceAction.php`, `Note`, `NotesServer.php`, `EmailVerificationTest.php`, `ImportNotes.php`, `Illuminate\Database\Eloquent\Factories\Factory`, `VoiceWriteTest.php`, `FolderTest.php`, `now`, `TestCase`, `App\Mcp\Tools\ShowInApp`, `Illuminate\Support\Str`, `Inertia\Response`, `PerformVoiceAction`, `NotesServerTest.php`, `WriteToolsTest.php`, `AuthenticationTest`, `HelpTest.php`, `ProfileUpdateTest`, `ConnectorTest.php`, `DatabaseSeeder.php`?**
  _High betweenness centrality (0.163) - this node is a cross-community bridge._
- **Should `reka-ui` be split into smaller, more focused modules?**
  _Cohesion score 0.048265460030165915 - nodes in this community are weakly interconnected._
- **Should `Illuminate\Foundation\Http\FormRequest` be split into smaller, more focused modules?**
  _Cohesion score 0.08502024291497975 - nodes in this community are weakly interconnected._