# Graph Report - notes  (2026-12-01)

## Corpus Check
- 443 files · ~112,942 words
- Verdict: corpus is large enough that graph structure adds value.
- Unclassified: 31 file(s) not represented in the graph (top: (none) 17, .service 4, .conf 2)

## Summary
- 2858 nodes · 5802 edges · 177 communities (108 shown, 69 thin omitted)
- Extraction: 96% EXTRACTED · 4% INFERRED · 0% AMBIGUOUS · INFERRED: 213 edges (avg confidence: 0.87)
- Token cost: 0 input · 0 output

## Graph Freshness
- Built from commit: `068db3c7`
- Run `git rev-parse HEAD` and compare to check if the graph is stale.
- Run `graphify update .` after code changes (no API cost).

## Community Hubs (Navigation)
- Folder
- ParseVoiceCommand
- Board
- reka-ui
- Illuminate\Foundation\Http\FormRequest
- button/index.ts
- Alert.vue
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
- @inertiajs/vue3
- FolderDialog.vue
- SelectContent.vue
- ParseVoiceCommand.php
- @lucide/vue
- LinkPreview
- NoteHtml
- vue
- PerformVoiceAction.php
- Sidebar.vue
- boardRouting.ts
- notes/Index.vue
- BoardTest.php
- TwoFactorRecoveryCodes.vue
- NotesKnowledge
- dependencies
- NoteList.vue
- Note
- User
- Illuminate\Http\Request
- with
- PasswordResetTest
- package.json
- InputOTPSlot.vue
- transfer/Index.vue
- Notes auf den Server bringen
- compilerOptions
- web.php
- types/index.ts
- WriteTool
- @inertiajs/vue3
- Illuminate\Database\Eloquent\Factories\Factory
- SidebarProvider.vue
- AppServiceProvider.php
- RegistrationTest.php
- AppSidebar.vue
- FolderTemplateTest.php
- GalaxyScene
- vite.config.ts
- now
- TestCase
- ParagraphReorder.vue
- App\Mcp\Tools\ShowInApp
- Database\Factories\UserFactory
- dragMove.ts
- ImportNotes
- galaxyScene.ts
- LoadHandbook
- PasskeyRegister.vue
- aliases
- App\Models\Folder
- Illuminate\Database\Schema\Blueprint
- ProfileUpdateTest
- PerformVoiceAction
- AvatarFallback.vue
- CommandPalette.vue
- NotesServerTest.php
- Sprachbefehle
- TooltipContent.vue
- Notizen schreiben
- Claude verbinden
- scripts
- AuthenticationTest
- save
- UserInfo.vue
- Pinwände
- composer.json
- require-dev
- updates
- Inertia\Response
- devDependencies
- Connector.vue
- Erste Schritte
- ConnectorTest.php
- 2026_12_03_000001_create_boards_tables.php
- require
- Galaxie
- Konto und Sicherheit
- Ordner
- 2026_12_04_000005_create_oauth_device_codes_table.php
- gridPath
- 2026_12_09_000001_add_template_to_folders.php
- WriteToolsTest.php
- FolderTree.vue
- galaxyLayout.ts
- 0001_01_01_000000_create_users_table.php
- Administration
- config
- scripts
- clampScale
- @inertiajs/vue3
- Roadmap
- 2026_12_06_000001_add_claude_permissions_and_remote_commands.php
- install-server.sh
- psr-4
- laravel
- 0001_01_01_000001_create_cache_table.php
- Illuminate\Database\Migrations\Migration
- 2025_08_14_170933_add_two_factor_columns_to_users_table.php
- 2026_11_27_000001_add_is_admin_to_users_table.php
- 2026_11_30_000001_create_folders_and_notes_tables.php
- 2026_12_01_000001_add_custom_title_to_notes_table.php
- Illuminate\Support\Facades\Schema
- 2026_12_04_000002_create_oauth_access_tokens_table.php
- 2026_12_04_000004_create_oauth_clients_table.php
- global.d.ts
- 2026_12_05_000001_add_theme_to_users_table.php
- DatabaseSeeder.php
- NoteLinkTest.php
- pnpm-workspace.yaml
- Profile.vue
- computeRoutes
- Import & Export
- Verschieben und Ordnen
- Suchen
- SecurityTest
- Illuminate\Support\Str
- useCurrentUrl.ts
- noteEditor.ts
- QuickNote.vue
- 2026_12_08_000001_add_galaxy_board.php
- TransferTest.php
- @fontsource-variable/bricolage-grotesque
- tailwind-merge
- three
- @tiptap/vue-3
- SheetContent.vue
- Regeln
- vue-input-otp
- .line
- 2026_12_04_000003_create_oauth_refresh_tokens_table.php

## God Nodes (most connected - your core abstractions)
1. `vue` - 143 edges
2. `User` - 105 edges
3. `cn()` - 94 edges
4. `reka-ui` - 78 edges
5. `Folder` - 60 edges
6. `@inertiajs/vue3` - 60 edges
7. `@lucide/vue` - 56 edges
8. `@vueuse/core` - 46 edges
9. `Note` - 45 edges
10. `Regeln` - 42 edges

## Surprising Connections (you probably didn't know these)
- `Komfort` --references--> `NoteHtml`  [INFERRED]
  ROADMAP.md → app/Support/NoteHtml.php
- `Regeln` --references--> `glowTexture()`  [INFERRED]
  CLAUDE.md → resources/js/lib/galaxyScene.ts
- `Regeln` --references--> `SaveFolder`  [INFERRED]
  CLAUDE.md → app/Actions/Folders/SaveFolder.php
- `Regeln` --references--> `ParseVoiceCommand`  [INFERRED]
  CLAUDE.md → app/Actions/Remote/ParseVoiceCommand.php
- `Regeln` --references--> `PerformVoiceAction`  [INFERRED]
  CLAUDE.md → app/Actions/Remote/PerformVoiceAction.php

## Import Cycles
- 2-file cycle: `resources/js/components/ui/badge/Badge.vue -> resources/js/components/ui/badge/index.ts -> resources/js/components/ui/badge/Badge.vue`
- 2-file cycle: `resources/js/components/ui/alert/Alert.vue -> resources/js/components/ui/alert/index.ts -> resources/js/components/ui/alert/Alert.vue`
- 2-file cycle: `resources/js/components/ui/button/Button.vue -> resources/js/components/ui/button/index.ts -> resources/js/components/ui/button/Button.vue`
- 3-file cycle: `resources/js/components/ui/sidebar/SidebarMenuButton.vue -> resources/js/components/ui/sidebar/SidebarMenuButtonChild.vue -> resources/js/components/ui/sidebar/index.ts -> resources/js/components/ui/sidebar/SidebarMenuButton.vue`

## Communities (177 total, 69 thin omitted)

### Community 0 - "Folder"
Cohesion: 0.11
Nodes (9): {closure#1}(), {closure#1}(), WrapInNewFolder, {closure#2}(), {closure#3}(), FolderController, {closure#2}(), Folder (+1 more)

### Community 2 - "Board"
Cohesion: 0.21
Nodes (6): {closure#5}(), {closure#1}(), BoardController, {closure#1}(), {closure#1}(), Board

### Community 3 - "reka-ui"
Cohesion: 0.05
Nodes (37): reka-ui, emits, forwarded, props, props, props, emits, forwarded (+29 more)

### Community 4 - "Illuminate\Foundation\Http\FormRequest"
Cohesion: 0.07
Nodes (8): PasswordValidationRules, BoardRequest, FolderRequest, NoteRequest, WrapFolderRequest, PasswordUpdateRequest, ProfileDeleteRequest, TwoFactorAuthenticationRequest

### Community 5 - "button/index.ts"
Cohesion: 0.06
Nodes (19): emit, name, { register, isLoading, error, isSupported }, showForm, Props, props, { verify, isLoading, error, isSupported }, inputRef (+11 more)

### Community 6 - "Alert.vue"
Cohesion: 0.38
Nodes (4): props, props, alertVariants, AlertVariants

### Community 7 - "SystemTest.php"
Cohesion: 0.08
Nodes (5): CreateNewUser, {closure#5}(), GET /(), {closure#12}(), {closure#14}()

### Community 8 - "@vueuse/core"
Cohesion: 0.05
Nodes (35): class-variance-authority, @vueuse/core, delegatedProps, props, badgeVariants, BadgeVariants, delegatedProps, props (+27 more)

### Community 9 - "GalaxyView.vue"
Cohesion: 0.05
Nodes (44): autoRotate, bornAfter(), card, choose(), collapsed, container, dayLabel(), expandTo() (+36 more)

### Community 10 - "Edit.vue"
Cohesion: 0.05
Nodes (42): fetchLinkPreview(), firstUrl(), LinkPreview, loneUrl(), editorText(), cleanTitle(), firstLine(), addLinkPreview() (+34 more)

### Community 11 - "Illuminate\Contracts\JsonSchema\JsonSchema"
Cohesion: 0.13
Nodes (9): CreateNote, DeleteNote, GetBoard, GetNote, ListBoards, ListNotes, SearchNotes, ShowInApp (+1 more)

### Community 12 - "EditorToolbar.vue"
Cohesion: 0.07
Nodes (29): checklist, copySelection(), cursorPlaced, dictating, emit, formatButtons, formatOpen, insertDictated() (+21 more)

### Community 13 - "VoiceCommand.vue"
Cohesion: 0.06
Nodes (56): busy, cancel(), canListen, Choice, choices, choose(), close(), collapse() (+48 more)

### Community 14 - "useAppearance.ts"
Cohesion: 0.10
Nodes (26): { appearance, updateAppearance }, tabs, appearance, getStoredAppearance(), handleSystemThemeChange(), initializeTheme(), LIGHT_ONLY_THEMES, mediaQuery() (+18 more)

### Community 15 - "dialog/index.ts"
Cohesion: 0.06
Nodes (23): emits, forwarded, props, props, delegatedProps, emits, forwarded, props (+15 more)

### Community 16 - "boards/Show.vue"
Cohesion: 0.07
Nodes (30): backHref, BoardLink, byId, Card, cards, confirmDelete, connect(), deleting (+22 more)

### Community 17 - "@inertiajs/vue3"
Cohesion: 0.21
Nodes (8): Props, Chapter, props, query, results, snippet(), terms, ChapterLink

### Community 18 - "FolderDialog.vue"
Cohesion: 0.08
Nodes (27): formAction, open, props, emit, open, passwordInput, color, customColor (+19 more)

### Community 19 - "SelectContent.vue"
Cohesion: 0.06
Nodes (19): emits, forwarded, props, delegatedProps, emits, forwarded, props, props (+11 more)

### Community 20 - "ParseVoiceCommand.php"
Cohesion: 0.12
Nodes (5): {closure#1}(), {closure#2}(), {closure#5}(), {closure#6}(), {closure#7}()

### Community 21 - "@lucide/vue"
Cohesion: 0.07
Nodes (20): @lucide/vue, delegatedProps, emits, forwarded, props, delegatedProps, emits, forwarded (+12 more)

### Community 22 - "LinkPreview"
Cohesion: 0.07
Nodes (14): EnsureAdmin, HandleAppearance, IntendedRedirect, {closure#1}(), LinkPreview, {closure#1}(), {closure#2}(), {closure#3}() (+6 more)

### Community 23 - "NoteHtml"
Cohesion: 0.11
Nodes (13): {closure#1}(), NoteHtml, {closure#2}(), {closure#1}(), {closure#3}(), {closure#1}(), {closure#2}(), {closure#3}() (+5 more)

### Community 24 - "vue"
Cohesion: 0.04
Nodes (54): vue, props, props, props, props, props, props, props (+46 more)

### Community 25 - "PerformVoiceAction.php"
Cohesion: 0.15
Nodes (3): ResetUserPassword, {closure#4}(), {closure#8}()

### Community 26 - "Sidebar.vue"
Cohesion: 0.09
Nodes (15): emits, forwarded, props, props, delegatedProps, props, props, props (+7 more)

### Community 27 - "boardRouting.ts"
Cohesion: 0.13
Nodes (25): anchor(), Bezier, bezierAt(), catmullRom(), center(), densify(), hits(), inflate() (+17 more)

### Community 28 - "notes/Index.vue"
Cohesion: 0.07
Nodes (18): backDropKey, backHref, backLabel, boardDialog, confirmDelete, creating, deleting, folderDialog (+10 more)

### Community 30 - "TwoFactorRecoveryCodes.vue"
Cohesion: 0.09
Nodes (13): { hasSetupData, clearTwoFactorAuthData }, Props, showSetupModal, isRecoveryCodesVisible, recoveryCodeSectionRef, { recoveryCodesList, fetchRecoveryCodes, errors }, errors, hasSetupData (+5 more)

### Community 33 - "dependencies"
Cohesion: 0.08
Nodes (25): dependencies, class-variance-authority@^0.7.1, clsx@^2.1.1, @fontsource/instrument-sans@^5.3.0, @inertiajs/vue3@^3.0.0, @laravel/passkeys@^0.2.0, @lucide/vue@^1.17.0, reka-ui@^2.9.8 (+17 more)

### Community 34 - "NoteList.vue"
Cohesion: 0.29
Nodes (7): formatListDate(), formatLongDate(), long, short, startOfDay(), time, weekday

### Community 35 - "Note"
Cohesion: 0.05
Nodes (21): {closure#2}(), Note, NotePolicy, NoteLinks, {closure#1}(), {closure#10}(), {closure#11}(), {closure#12}() (+13 more)

### Community 36 - "User"
Cohesion: 0.12
Nodes (4): RemoteControl, {closure#1}(), User, BoardPolicy

### Community 37 - "Illuminate\Http\Request"
Cohesion: 0.07
Nodes (16): BoardList, LinkPreviewController, NoteController, ShareController, PaletteController, RemoteController, ConnectorController, {closure#2}() (+8 more)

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

### Community 45 - "web.php"
Cohesion: 0.08
Nodes (6): SystemController, {closure#1}(), {closure#2}(), ServerTasks, {closure#1}(), {closure#4}()

### Community 46 - "types/index.ts"
Cohesion: 0.09
Nodes (10): className, Props, props, Props, Props, Props, { breadcrumbs = [] }, BreadcrumbItem (+2 more)

### Community 47 - "WriteTool"
Cohesion: 0.18
Nodes (5): DeleteFolder, SaveFolder, CreateFolder, DeleteFolder, WriteTool

### Community 48 - "@inertiajs/vue3"
Cohesion: 0.07
Nodes (16): Props, props, uniqueErrors, code, { copy, copied }, isOpen, modalConfig, pinInputContainerRef (+8 more)

### Community 49 - "Illuminate\Database\Eloquent\Factories\Factory"
Cohesion: 0.13
Nodes (3): BoardFactory, FolderFactory, NoteFactory

### Community 50 - "SidebarProvider.vue"
Cohesion: 0.14
Nodes (17): openPalette(), stop, emits, isMobile, open, openMobile, props, setOpen() (+9 more)

### Community 53 - "AppSidebar.vue"
Cohesion: 0.09
Nodes (12): activeId, activePath, isAdmin, { isCurrentUrl, isCurrentOrParentUrl }, page, { setOpenMobile }, showFolderDialog, Props (+4 more)

### Community 56 - "vite.config.ts"
Cohesion: 0.15
Nodes (12): @inertiajs/vite@^3.0.0, laravel-vite-plugin@^3.0.0, @laravel/vite-plugin-wayfinder@^0.1.3, @tailwindcss/vite@^4.1.11, vite-plus@1.4.0, @vitejs/plugin-vue@^6.0.0, @inertiajs/vite, laravel-vite-plugin (+4 more)

### Community 57 - "now"
Cohesion: 0.14
Nodes (5): {closure#1}(), {closure#1}(), {closure#2}(), EmailVerificationTest, {closure#1}()

### Community 58 - "TestCase"
Cohesion: 0.14
Nodes (8): {closure#1}(), PasswordConfirmationTest, {closure#1}(), TwoFactorChallengeTest, ExampleTest, {closure#1}(), {closure#2}(), TestCase

### Community 59 - "ParagraphReorder.vue"
Cohesion: 0.14
Nodes (16): autoScroll(), changed, draggingKey, emit, { groups, gaps }, Item, items, list (+8 more)

### Community 62 - "dragMove.ts"
Cohesion: 0.18
Nodes (13): attach(), autoScroll(), begin(), DragElement, DragSource, findTarget(), finish(), perform() (+5 more)

### Community 64 - "galaxyScene.ts"
Cohesion: 0.21
Nodes (8): ageGlow(), GalaxyLayout, seeded(), BOARD_STRING, GALAXY_STRING, glowTexture(), Pick, StarLayer

### Community 66 - "PasskeyRegister.vue"
Cohesion: 0.13
Nodes (7): Props, Props, props, Auth, Passkey, TwoFactorConfigContent, User

### Community 67 - "aliases"
Cohesion: 0.12
Nodes (15): aliases, components, composables, lib, ui, utils, iconLibrary, $schema (+7 more)

### Community 68 - "App\Models\Folder"
Cohesion: 0.05
Nodes (29): {closure#3}(), {closure#4}(), {closure#6}(), {closure#7}(), {closure#8}(), {closure#9}(), {closure#1}(), {closure#2}() (+21 more)

### Community 69 - "Illuminate\Database\Schema\Blueprint"
Cohesion: 0.20
Nodes (7): {closure#1}(), {closure#2}(), {closure#3}(), {closure#1}(), {closure#3}(), {closure#5}(), {closure#6}()

### Community 72 - "AvatarFallback.vue"
Cohesion: 0.25
Nodes (4): props, delegatedProps, props, props

### Community 73 - "CommandPalette.vue"
Cohesion: 0.07
Nodes (19): active, choose(), commands, found, go(), Item, items, onKey() (+11 more)

### Community 74 - "NotesServerTest.php"
Cohesion: 0.19
Nodes (7): audiNotes(), {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), {closure#6}()

### Community 75 - "Sprachbefehle"
Cohesion: 0.17
Nodes (11): Anlegen, schreiben und ändern, Auch über Claude, Datenschutz, Diktieren in einer Notiz, Gut zu wissen, Mehrere Befehle in einem Satz, Nur in der Galaxie, So geht's (+3 more)

### Community 76 - "TooltipContent.vue"
Cohesion: 0.10
Nodes (12): delegatedProps, { isMobile, state }, props, emits, forwarded, props, delegatedProps, emits (+4 more)

### Community 77 - "Notizen schreiben"
Cohesion: 0.12
Nodes (15): Absätze umsortieren, Anheften, Automatisches Speichern, Checklisten, Formatieren, Links mit Vorschau, Notizen schreiben, Notizen verknüpfen ([[…]]) (+7 more)

### Community 78 - "Claude verbinden"
Cohesion: 0.20
Nodes (9): Claude verbinden, Die Werkzeuge im Überblick, Einrichten, In der offenen App zeigen, Notizen verbinden lassen, Sicherheit, Verbindung trennen, Was Claude darf (+1 more)

### Community 79 - "scripts"
Cohesion: 0.15
Nodes (13): scripts, ci:check, dev, lint, lint:check, post-autoload-dump, post-create-project-cmd, post-root-package-install (+5 more)

### Community 82 - "save"
Cohesion: 0.20
Nodes (13): vue-sonner@^2.0.0, vue-sonner, sendJson(), xsrfToken(), dirty(), makeTemplate(), moveTo(), onBeforeUnload() (+5 more)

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

### Community 88 - "Inertia\Response"
Cohesion: 0.09
Nodes (6): Controller, GalaxyController, ProfileController, SecurityController, ThemeController, TransferController

### Community 89 - "devDependencies"
Cohesion: 0.15
Nodes (13): devDependencies, concurrently@^10.0.3, @types/node@^22.13.5, @types/three@0.187.0, typescript@^5.2.2, vite@npm:@voidzero-dev/vite-plus-core@1.4.0, vue-tsc@^3.3.13, concurrently (+5 more)

### Community 90 - "Connector.vue"
Cohesion: 0.10
Nodes (12): Props, props, buttonVariants, ButtonVariants, { isCurrentOrParentUrl }, sidebarNavItems, App, busy (+4 more)

### Community 91 - "Erste Schritte"
Cohesion: 0.29
Nodes (6): Als App auf den Home-Bildschirm, Anmelden, Die erste Notiz, Die Seitenleiste, Die Startseite, Erste Schritte

### Community 92 - "ConnectorTest.php"
Cohesion: 0.21
Nodes (4): {closure#1}(), {closure#3}(), {closure#5}(), connectedClient()

### Community 93 - "2026_12_03_000001_create_boards_tables.php"
Cohesion: 0.33
Nodes (3): {closure#1}(), {closure#2}(), {closure#3}()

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
Cohesion: 0.25
Nodes (7): Anlegen, Löschen, Name und Farbe, Ordner, Unterordner, Vorlage für neue Notizen, Zählung

### Community 101 - "WriteToolsTest.php"
Cohesion: 0.26
Nodes (7): {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), {closure#6}(), {closure#7}(), writer()

### Community 102 - "FolderTree.vue"
Cohesion: 0.13
Nodes (11): props, style, blockers(), expanded, page, props, descendantIds(), folderDropBlockers() (+3 more)

### Community 103 - "galaxyLayout.ts"
Cohesion: 0.15
Nodes (14): advance(), buildLayout(), cloudRadius(), FolderNode, GalaxyFolder, GalaxyNote, NoteNode, onOrbit() (+6 more)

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

### Community 108 - "clampScale"
Cohesion: 0.25
Nodes (8): bringToFront(), clampScale(), fit(), onPointerMove(), onWheel(), toWorld(), zoomAt(), zoomButton()

### Community 109 - "@inertiajs/vue3"
Cohesion: 0.18
Nodes (5): @inertiajs/vue3, Props, page, { title = '', description = '' }, initializeFlashToast()

### Community 110 - "Roadmap"
Cohesion: 0.25
Nodes (7): Galaxie, Grundlagen, Komfort, Roadmap, Später, Verknüpfen, Wissen schnell reinbekommen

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

### Community 125 - "global.d.ts"
Cohesion: 0.13
Nodes (13): @inertiajs/core, InertiaConfig, vite/client, ImportMeta, ImportMetaEnv, vue, ComponentCustomProperties, GlobalDirectives (+5 more)

### Community 155 - "computeRoutes"
Cohesion: 0.67
Nodes (3): computeRoutes(), rectOf(), scheduleRoutes()

### Community 156 - "Import & Export"
Cohesion: 0.40
Nodes (4): Dateiformat, Exportieren, Import & Export, Importieren

### Community 157 - "Verschieben und Ordnen"
Cohesion: 0.40
Nodes (4): Drag & Drop, Verschieben-Dialog, Verschieben und Ordnen, Überordner erstellen

### Community 158 - "Suchen"
Cohesion: 0.50
Nodes (3): Befehlspalette (Strg + K), So funktioniert die Suche, Suchen

### Community 161 - "useCurrentUrl.ts"
Cohesion: 0.33
Nodes (8): currentUrlReactive, page, useCurrentUrl(), isCurrentOrParentUrl(), isCurrentUrl(), whenCurrentUrl(), UseCurrentUrlReturn, toUrl()

### Community 162 - "noteEditor.ts"
Cohesion: 0.19
Nodes (13): Checklist, isBlankNode(), noteExtensions(), NoteLink, paragraphAround(), ParagraphGroups, paragraphGroups(), ParagraphMarks (+5 more)

### Community 165 - "QuickNote.vue"
Cohesion: 0.29
Nodes (4): creating, HIDDEN_ON, page, visible

### Community 166 - "2026_12_08_000001_add_galaxy_board.php"
Cohesion: 0.40
Nodes (3): {closure#1}(), {closure#2}(), up()

### Community 167 - "TransferTest.php"
Cohesion: 0.13
Nodes (14): ExportNotes, LinkNotes, {closure#10}(), {closure#11}(), {closure#13}(), {closure#14}(), {closure#3}(), {closure#4}() (+6 more)

### Community 172 - "SheetContent.vue"
Cohesion: 0.22
Nodes (7): delegatedProps, emits, forwarded, props, SheetContentProps, delegatedProps, props

### Community 173 - "Regeln"
Cohesion: 0.17
Nodes (8): NotesFormat, Themes, Arbeitsweise, Befehle, CLAUDE.md – Notes, graphify, Regeln, Stack

### Community 178 - ".line"
Cohesion: 0.40
Nodes (3): {closure#4}(), {closure#1}(), {closure#2}()

## Knowledge Gaps
- **69 thin communities (<3 nodes) omitted from report** — run `graphify query` to explore isolated nodes.

## Suggested Questions
_Questions this graph is uniquely positioned to answer:_

- **Why does `Regeln` connect `Regeln` to `Folder`, `ParseVoiceCommand`, `Board`, `SystemTest.php`, `VoiceCommand.vue`, `NoteHtml`, `NotesKnowledge`, `noteEditor.ts`, `Note`, `User`, `Illuminate\Http\Request`, `TransferTest.php`, `web.php`, `WriteTool`, `GalaxyScene`, `ParagraphReorder.vue`, `galaxyScene.ts`, `PerformVoiceAction`, `Inertia\Response`, `galaxyLayout.ts`?**
  _High betweenness centrality (0.410) - this node is a cross-community bridge._
- **Should `Folder` be split into smaller, more focused modules?**
  _Cohesion score 0.112375533428165 - nodes in this community are weakly interconnected._
- **Why does `vue` connect `vue` to `reka-ui`, `button/index.ts`, `Alert.vue`, `@vueuse/core`, `GalaxyView.vue`, `Edit.vue`, `EditorToolbar.vue`, `VoiceCommand.vue`, `useAppearance.ts`, `dialog/index.ts`, `boards/Show.vue`, `@inertiajs/vue3`, `FolderDialog.vue`, `SelectContent.vue`, `@lucide/vue`, `Sidebar.vue`, `notes/Index.vue`, `TwoFactorRecoveryCodes.vue`, `dependencies`, `useCurrentUrl.ts`, `QuickNote.vue`, `package.json`, `InputOTPSlot.vue`, `transfer/Index.vue`, `SheetContent.vue`, `types/index.ts`, `@inertiajs/vue3`, `SidebarProvider.vue`, `AppSidebar.vue`, `ParagraphReorder.vue`, `dragMove.ts`, `AvatarFallback.vue`, `CommandPalette.vue`, `TooltipContent.vue`, `UserInfo.vue`, `Connector.vue`, `FolderTree.vue`, `galaxyLayout.ts`, `@inertiajs/vue3`, `global.d.ts`?**
  _High betweenness centrality (0.197) - this node is a cross-community bridge._
- **Should `reka-ui` be split into smaller, more focused modules?**
  _Cohesion score 0.04716981132075472 - nodes in this community are weakly interconnected._
- **Why does `onAppCommand()` connect `galaxyLayout.ts` to `GalaxyView.vue`, `Edit.vue`, `VoiceCommand.vue`, `Regeln`, `notes/Index.vue`?**
  _High betweenness centrality (0.145) - this node is a cross-community bridge._
- **Should `Illuminate\Foundation\Http\FormRequest` be split into smaller, more focused modules?**
  _Cohesion score 0.06825396825396825 - nodes in this community are weakly interconnected._
- **Should `button/index.ts` be split into smaller, more focused modules?**
  _Cohesion score 0.06349206349206349 - nodes in this community are weakly interconnected._