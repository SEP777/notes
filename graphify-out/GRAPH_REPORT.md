# Graph Report - notes  (2026-12-01)

## Corpus Check
- 425 files · ~98,801 words
- Verdict: corpus is large enough that graph structure adds value.
- Unclassified: 31 file(s) not represented in the graph (top: (none) 17, .service 4, .conf 2)

## Summary
- 2643 nodes · 5329 edges · 174 communities (111 shown, 63 thin omitted)
- Extraction: 97% EXTRACTED · 3% INFERRED · 0% AMBIGUOUS · INFERRED: 175 edges (avg confidence: 0.87)
- Token cost: 0 input · 0 output

## Graph Freshness
- Built from commit: `c74f4d59`
- Run `git rev-parse HEAD` and compare to check if the graph is stale.
- Run `graphify update .` after code changes (no API cost).

## Community Hubs (Navigation)
- Folder
- ParseVoiceCommand
- Board
- reka-ui
- Illuminate\Foundation\Http\FormRequest
- Login.vue
- sidebar/index.ts
- @vueuse/core
- GalaxyView.vue
- Edit.vue
- Illuminate\Contracts\JsonSchema\JsonSchema
- EditorToolbar.vue
- VoiceCommand.vue
- useAppearance.ts
- DialogContent.vue
- boards/Show.vue
- RemoteTest.php
- FolderDialog.vue
- SelectContent.vue
- Illuminate\Support\Str
- @lucide/vue
- BoardController.php
- NoteHtml
- vite.config.ts
- Sidebar.vue
- boardRouting.ts
- notes/Index.vue
- TwoFactorSetupModal.vue
- Controller
- dependencies
- Connector.vue
- NotesKnowledge
- User
- FortifyServiceProvider
- with
- TestCase
- package.json
- InputOTPSlot.vue
- transfer/Index.vue
- Notes auf den Server bringen
- compilerOptions
- App\Http\Controllers\Transfer\TransferController
- types/index.ts
- WriteToolsTest.php
- @inertiajs/vue3
- Illuminate\Database\Eloquent\Factories\Factory
- SidebarProvider.vue
- ServerTasks
- Illuminate\Http\Request
- AppSidebar.vue
- VoiceWriteTest.php
- GalaxyScene
- devDependencies
- now
- PasswordResetTest.php
- ParagraphReorder.vue
- performStep
- dragMove.ts
- bootstrap/app.php
- galaxyScene.ts
- Inertia\Inertia
- Laravel\Fortify\Features
- aliases
- Appearance.vue
- Illuminate\Database\Schema\Blueprint
- Security.vue
- PerformVoiceAction
- noteEditor.ts
- System.vue
- @inertiajs/vue3
- Sprachbefehle
- TooltipContent.vue
- Notizen schreiben
- Claude verbinden
- scripts
- remoteCommands.ts
- ParseVoiceCommand.php
- NoteList.vue
- UserInfo.vue
- Pinwände
- composer.json
- require-dev
- updates
- SecurityTest.php
- NavMain.vue
- TwoFactorChallengeTest
- Erste Schritte
- ConnectorTest.php
- RegistrationTest.php
- require
- Galaxie
- Konto und Sicherheit
- Ordner
- Illuminate\Database\Migrations\Migration
- TransferTest.php
- Collapsible.vue
- WriteTool
- useCurrentUrl.ts
- FolderDialog.vue
- NotesServerTest.php
- Administration
- config
- scripts
- Breadcrumbs.vue
- 0001_01_01_000002_create_jobs_table.php
- AvatarFallback.vue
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
- 2026_12_04_000005_create_oauth_device_codes_table.php
- 2026_12_05_000001_add_theme_to_users_table.php
- DatabaseSeeder.php
- SidebarMenuSkeleton.vue
- pnpm-workspace.yaml
- AppContent.vue
- Regeln
- RemoteCommand
- Import & Export
- Verschieben und Ordnen
- Suchen
- PerformVoiceAction.php
- UserFactory.php
- NavUser.vue
- SheetContent.vue
- BoardRequest
- Alert.vue
- Note
- 0001_01_01_000000_create_users_table.php
- Button.vue
- app.ts
- Dialog.vue
- DialogTitle.vue

## God Nodes (most connected - your core abstractions)
1. `vue` - 139 edges
2. `User` - 111 edges
3. `cn()` - 94 edges
4. `reka-ui` - 78 edges
5. `Folder` - 66 edges
6. `Note` - 62 edges
7. `@inertiajs/vue3` - 57 edges
8. `@lucide/vue` - 53 edges
9. `@vueuse/core` - 46 edges
10. `NotesKnowledge` - 42 edges

## Surprising Connections (you probably didn't know these)
- `Regeln` --references--> `SaveFolder`  [INFERRED]
  CLAUDE.md → app/Actions/Folders/SaveFolder.php
- `Regeln` --references--> `ParseVoiceCommand`  [INFERRED]
  CLAUDE.md → app/Actions/Remote/ParseVoiceCommand.php
- `Regeln` --references--> `PerformVoiceAction`  [INFERRED]
  CLAUDE.md → app/Actions/Remote/PerformVoiceAction.php
- `Regeln` --references--> `RemoteControl`  [INFERRED]
  CLAUDE.md → app/Actions/Remote/RemoteControl.php
- `Regeln` --references--> `NotesFormat`  [INFERRED]
  CLAUDE.md → app/Actions/Transfer/NotesFormat.php

## Import Cycles
- 2-file cycle: `resources/js/components/ui/badge/Badge.vue -> resources/js/components/ui/badge/index.ts -> resources/js/components/ui/badge/Badge.vue`
- 2-file cycle: `resources/js/components/ui/alert/Alert.vue -> resources/js/components/ui/alert/index.ts -> resources/js/components/ui/alert/Alert.vue`
- 2-file cycle: `resources/js/components/ui/button/Button.vue -> resources/js/components/ui/button/index.ts -> resources/js/components/ui/button/Button.vue`
- 3-file cycle: `resources/js/components/ui/sidebar/SidebarMenuButton.vue -> resources/js/components/ui/sidebar/SidebarMenuButtonChild.vue -> resources/js/components/ui/sidebar/index.ts -> resources/js/components/ui/sidebar/SidebarMenuButton.vue`

## Communities (174 total, 63 thin omitted)

### Community 0 - "Folder"
Cohesion: 0.10
Nodes (13): {closure#1}(), DeleteFolder, SaveFolder, {closure#1}(), WrapInNewFolder, {closure#5}(), {closure#2}(), {closure#3}() (+5 more)

### Community 2 - "Board"
Cohesion: 0.17
Nodes (7): {closure#4}(), {closure#1}(), BoardController, {closure#1}(), {closure#1}(), Board, BoardPolicy

### Community 3 - "reka-ui"
Cohesion: 0.05
Nodes (36): reka-ui, emits, forwarded, props, delegatedProps, emits, forwarded, props (+28 more)

### Community 4 - "Illuminate\Foundation\Http\FormRequest"
Cohesion: 0.08
Nodes (8): CreateNewUser, ResetUserPassword, PasswordValidationRules, NoteRequest, WrapFolderRequest, PasswordUpdateRequest, ProfileDeleteRequest, TwoFactorAuthenticationRequest

### Community 5 - "Login.vue"
Cohesion: 0.08
Nodes (17): @laravel/passkeys, emit, name, { register, isLoading, error, isSupported }, showForm, Props, props, { verify, isLoading, error, isSupported } (+9 more)

### Community 6 - "sidebar/index.ts"
Cohesion: 0.04
Nodes (56): vue, props, props, props, props, props, props, props (+48 more)

### Community 8 - "@vueuse/core"
Cohesion: 0.05
Nodes (35): class-variance-authority, @vueuse/core, delegatedProps, props, badgeVariants, BadgeVariants, delegatedProps, props (+27 more)

### Community 9 - "GalaxyView.vue"
Cohesion: 0.06
Nodes (34): autoRotate, card, choose(), collapsed, container, expandTo(), failed, folderById (+26 more)

### Community 10 - "Edit.vue"
Cohesion: 0.06
Nodes (40): vue-sonner@^2.0.0, vue-sonner, editorText(), cleanTitle(), firstLine(), boardHref, body, confirmDelete (+32 more)

### Community 11 - "Illuminate\Contracts\JsonSchema\JsonSchema"
Cohesion: 0.13
Nodes (9): CreateNote, DeleteFolder, GetNote, ListBoards, {closure#2}(), ListNotes, ShowInApp, UpdateFolder (+1 more)

### Community 12 - "EditorToolbar.vue"
Cohesion: 0.07
Nodes (27): copySelection(), cursorPlaced, dictating, emit, formatButtons, formatOpen, insertDictated(), justCopied (+19 more)

### Community 13 - "VoiceCommand.vue"
Cohesion: 0.08
Nodes (30): busy, canListen, Choice, choices, close(), expanded, flash, focusInput() (+22 more)

### Community 14 - "useAppearance.ts"
Cohesion: 0.21
Nodes (14): { appearance, updateAppearance }, tabs, appearance, getStoredAppearance(), handleSystemThemeChange(), initializeTheme(), LIGHT_ONLY_THEMES, mediaQuery() (+6 more)

### Community 15 - "DialogContent.vue"
Cohesion: 0.25
Nodes (6): delegatedProps, emits, forwarded, props, delegatedProps, props

### Community 16 - "boards/Show.vue"
Cohesion: 0.06
Nodes (43): sendJson(), xsrfToken(), backHref, BoardLink, bringToFront(), byId, Card, cards (+35 more)

### Community 18 - "FolderDialog.vue"
Cohesion: 0.09
Nodes (20): formAction, open, props, emit, open, passwordInput, choose(), emit (+12 more)

### Community 19 - "SelectContent.vue"
Cohesion: 0.06
Nodes (19): emits, forwarded, props, delegatedProps, emits, forwarded, props, props (+11 more)

### Community 21 - "@lucide/vue"
Cohesion: 0.07
Nodes (21): @lucide/vue, delegatedProps, emits, forwarded, props, delegatedProps, emits, forwarded (+13 more)

### Community 22 - "BoardController.php"
Cohesion: 0.13
Nodes (14): {closure#2}(), {closure#3}(), {closure#5}(), {closure#6}(), {closure#7}(), {closure#8}(), {closure#1}(), {closure#3}() (+6 more)

### Community 23 - "NoteHtml"
Cohesion: 0.09
Nodes (18): {closure#1}(), NoteHtml, {closure#2}(), Galaxie, Grundlagen, Komfort, Roadmap, Später (+10 more)

### Community 25 - "vite.config.ts"
Cohesion: 0.15
Nodes (12): @inertiajs/vite@^3.0.0, laravel-vite-plugin@^3.0.0, @laravel/vite-plugin-wayfinder@^0.1.3, @tailwindcss/vite@^4.1.11, vite-plus@1.4.0, @vitejs/plugin-vue@^6.0.0, @inertiajs/vite, laravel-vite-plugin (+4 more)

### Community 26 - "Sidebar.vue"
Cohesion: 0.09
Nodes (15): emits, forwarded, props, props, delegatedProps, props, props, props (+7 more)

### Community 27 - "boardRouting.ts"
Cohesion: 0.11
Nodes (27): anchor(), Bezier, bezierAt(), catmullRom(), center(), densify(), gridPath(), Heap (+19 more)

### Community 28 - "notes/Index.vue"
Cohesion: 0.05
Nodes (32): blockers(), expanded, page, props, descendantIds(), folderDropBlockers(), FolderNode, backDropKey (+24 more)

### Community 30 - "TwoFactorSetupModal.vue"
Cohesion: 0.06
Nodes (22): { hasSetupData, clearTwoFactorAuthData }, showSetupModal, code, { copy, copied }, isOpen, modalConfig, pinInputContainerRef, Props (+14 more)

### Community 32 - "Controller"
Cohesion: 0.08
Nodes (7): BoardList, Controller, GalaxyController, ConnectorController, ProfileController, SecurityController, ThemeController

### Community 33 - "dependencies"
Cohesion: 0.08
Nodes (24): dependencies, class-variance-authority@^0.7.1, clsx@^2.1.1, @fontsource/instrument-sans@^5.3.0, @fontsource-variable/bricolage-grotesque@^5.3.0, @inertiajs/vue3@^3.0.0, @laravel/passkeys@^0.2.0, @lucide/vue@^1.17.0 (+16 more)

### Community 34 - "Connector.vue"
Cohesion: 0.08
Nodes (9): Props, { isCurrentOrParentUrl }, sidebarNavItems, App, busy, copied, disconnecting, props (+1 more)

### Community 37 - "FortifyServiceProvider"
Cohesion: 0.12
Nodes (5): AppServiceProvider, {closure#1}(), {closure#2}(), FortifyServiceProvider, {closure#1}()

### Community 38 - "with"
Cohesion: 0.10
Nodes (20): runs-on, steps, jobs, ci, name, on, pull_request, push (+12 more)

### Community 39 - "TestCase"
Cohesion: 0.14
Nodes (5): {closure#1}(), PasswordConfirmationTest, ExampleTest, ProfileUpdateTest, TestCase

### Community 40 - "package.json"
Cohesion: 0.13
Nodes (20): optionalDependencies, @laravel/multiplex@^0.4.1, lightningcss-linux-x64-gnu@^1.29.1, lightningcss-win32-x64-msvc@^1.29.1, @rollup/rollup-linux-x64-gnu@4.9.5, @rollup/rollup-win32-x64-msvc@4.9.5, @tailwindcss/oxide-linux-x64-gnu@^4.0.1, @tailwindcss/oxide-win32-x64-msvc@^4.0.1 (+12 more)

### Community 41 - "InputOTPSlot.vue"
Cohesion: 0.10
Nodes (16): vue-input-otp@^0.3.2, vue-input-otp, delegatedProps, emits, forwarded, props, delegatedProps, forwarded (+8 more)

### Community 42 - "transfer/Index.vue"
Cohesion: 0.15
Nodes (10): tree, options, buildFolderTree(), flattenFolderTree(), exportUrl, fileInput, folderOptions, form (+2 more)

### Community 43 - "Notes auf den Server bringen"
Cohesion: 0.11
Nodes (16): 1. DNS, 2. Installationsskript auf den Server kopieren und starten, 3. Konto anlegen, Claude-Connector, Einmalig: Installation, Mikrofon für Sprachbefehle, Notes auf den Server bringen, PHP nach dem Update neu laden (einmalig nachziehen) (+8 more)

### Community 44 - "compilerOptions"
Cohesion: 0.10
Nodes (20): compilerOptions, allowJs, esModuleInterop, forceConsistentCasingInFileNames, isolatedModules, jsx, jsxImportSource, lib (+12 more)

### Community 45 - "App\Http\Controllers\Transfer\TransferController"
Cohesion: 0.20
Nodes (4): ExportNotes, {closure#2}(), ImportNotes, TransferController

### Community 46 - "types/index.ts"
Cohesion: 0.27
Nodes (3): Props, { breadcrumbs = [] }, BreadcrumbItem

### Community 47 - "WriteToolsTest.php"
Cohesion: 0.29
Nodes (8): CreateFolder, {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), {closure#6}(), {closure#7}(), writer()

### Community 48 - "@inertiajs/vue3"
Cohesion: 0.09
Nodes (9): @inertiajs/vue3, Props, props, uniqueErrors, Props, isRecoveryCodesVisible, recoveryCodeSectionRef, { recoveryCodesList, fetchRecoveryCodes, errors } (+1 more)

### Community 49 - "Illuminate\Database\Eloquent\Factories\Factory"
Cohesion: 0.12
Nodes (3): BoardFactory, FolderFactory, NoteFactory

### Community 50 - "SidebarProvider.vue"
Cohesion: 0.15
Nodes (16): stop, emits, isMobile, open, openMobile, props, setOpen(), setOpenMobile() (+8 more)

### Community 51 - "ServerTasks"
Cohesion: 0.18
Nodes (3): SystemController, ServerTasks, {closure#1}()

### Community 52 - "Illuminate\Http\Request"
Cohesion: 0.10
Nodes (14): NoteController, RemoteController, IntendedRedirect, {closure#1}(), {closure#10}(), {closure#2}(), {closure#3}(), {closure#4}() (+6 more)

### Community 53 - "AppSidebar.vue"
Cohesion: 0.15
Nodes (7): activeId, activePath, isAdmin, { isCurrentUrl, isCurrentOrParentUrl }, page, { setOpenMobile }, showFolderDialog

### Community 54 - "VoiceWriteTest.php"
Cohesion: 0.32
Nodes (15): {closure#1}(), {closure#10}(), {closure#11}(), {closure#12}(), {closure#13}(), {closure#2}(), {closure#3}(), {closure#4}() (+7 more)

### Community 55 - "GalaxyScene"
Cohesion: 0.14
Nodes (3): GalaxyLayout, Vec3, GalaxyScene

### Community 56 - "devDependencies"
Cohesion: 0.15
Nodes (13): devDependencies, concurrently@^10.0.3, @types/node@^22.13.5, @types/three@0.187.0, typescript@^5.2.2, vite@npm:@voidzero-dev/vite-plus-core@1.4.0, vue-tsc@^3.3.13, concurrently (+5 more)

### Community 57 - "now"
Cohesion: 0.19
Nodes (4): {closure#1}(), {closure#1}(), {closure#2}(), EmailVerificationTest

### Community 59 - "ParagraphReorder.vue"
Cohesion: 0.14
Nodes (16): @tiptap/core@3.33.1, @tiptap/core, autoScroll(), changed, draggingKey, emit, { groups, gaps }, Item (+8 more)

### Community 61 - "performStep"
Cohesion: 0.22
Nodes (18): cancel(), choose(), collapse(), confirmPending(), done(), failed(), performStep(), pickChoice() (+10 more)

### Community 62 - "dragMove.ts"
Cohesion: 0.21
Nodes (13): attach(), cancelPress(), autoScroll(), begin(), DragElement, DragSource, findTarget(), finish() (+5 more)

### Community 63 - "bootstrap/app.php"
Cohesion: 0.10
Nodes (8): EnsureAdmin, HandleAppearance, {closure#2}(), HandleInertiaRequests, {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}()

### Community 64 - "galaxyScene.ts"
Cohesion: 0.15
Nodes (13): ageGlow(), buildLayout(), FolderNode, GalaxyFolder, GalaxyNote, NoteNode, RING_GAP, savedGalaxyView (+5 more)

### Community 65 - "Inertia\Inertia"
Cohesion: 0.18
Nodes (3): LoadHandbook, {closure#1}(), HelpController

### Community 67 - "aliases"
Cohesion: 0.12
Nodes (15): aliases, components, composables, lib, ui, utils, iconLibrary, $schema (+7 more)

### Community 68 - "Appearance.vue"
Cohesion: 0.21
Nodes (9): applyTheme(), initializeThemes(), isLightOnly(), ThemeId, THEMES, choose(), current, page (+1 more)

### Community 69 - "Illuminate\Database\Schema\Blueprint"
Cohesion: 0.20
Nodes (7): {closure#1}(), {closure#3}(), {closure#5}(), {closure#6}(), {closure#1}(), {closure#2}(), {closure#3}()

### Community 70 - "Security.vue"
Cohesion: 0.09
Nodes (16): Props, Props, Props, props, Auth, Passkey, TwoFactorConfigContent, User (+8 more)

### Community 72 - "noteEditor.ts"
Cohesion: 0.15
Nodes (16): @tiptap/extensions@3.33.1, @tiptap/pm@3.33.1, @tiptap/starter-kit@3.33.1, @tiptap/extensions, @tiptap/pm, @tiptap/starter-kit, isBlankNode(), joinParagraphs() (+8 more)

### Community 73 - "System.vue"
Cohesion: 0.12
Nodes (8): busy, data, Payload, percent, props, savingRegistration, stateLabel, UpdateStatus

### Community 74 - "@inertiajs/vue3"
Cohesion: 0.21
Nodes (8): Props, Chapter, props, query, results, snippet(), terms, ChapterLink

### Community 75 - "Sprachbefehle"
Cohesion: 0.17
Nodes (11): Anlegen, schreiben und ändern, Auch über Claude, Datenschutz, Diktieren in einer Notiz, Gut zu wissen, Mehrere Befehle in einem Satz, Nur in der Galaxie, So geht's (+3 more)

### Community 76 - "TooltipContent.vue"
Cohesion: 0.14
Nodes (9): emits, forwarded, props, delegatedProps, emits, forwarded, props, props (+1 more)

### Community 77 - "Notizen schreiben"
Cohesion: 0.18
Nodes (10): Absätze umsortieren, Anheften, Automatisches Speichern, Formatieren, Notizen schreiben, Text, Titel, Weitere Aktionen (+2 more)

### Community 78 - "Claude verbinden"
Cohesion: 0.22
Nodes (8): Claude verbinden, Die Werkzeuge im Überblick, Einrichten, In der offenen App zeigen, Sicherheit, Verbindung trennen, Was Claude darf, Ändern und Löschen erlauben

### Community 79 - "scripts"
Cohesion: 0.15
Nodes (13): scripts, ci:check, dev, lint, lint:check, post-autoload-dump, post-create-project-cmd, post-root-package-install (+5 more)

### Community 80 - "remoteCommands.ts"
Cohesion: 0.15
Nodes (7): AppCommand, Handler, handlers, startRemotePolling(), poll(), ViewContext, waiting

### Community 81 - "ParseVoiceCommand.php"
Cohesion: 0.14
Nodes (5): {closure#1}(), {closure#2}(), {closure#5}(), {closure#6}(), {closure#7}()

### Community 82 - "NoteList.vue"
Cohesion: 0.20
Nodes (8): formatListDate(), formatLongDate(), long, short, startOfDay(), time, weekday, vDragMove

### Community 83 - "UserInfo.vue"
Cohesion: 0.19
Nodes (8): { getInitials }, Props, props, showAvatar, getInitial(), getInitials(), useInitials(), UseInitialsReturn

### Community 84 - "Pinwände"
Cohesion: 0.22
Nodes (8): Anlegen, Bewegen und Zoomen, Karten, Notiz von der Pinwand öffnen, Pinwände, Umbenennen und löschen, Verbinden, Welche Notizen erscheinen

### Community 85 - "composer.json"
Cohesion: 0.17
Nodes (11): autoload-dev, psr-4, description, keywords, license, minimum-stability, name, prefer-stable (+3 more)

### Community 86 - "require-dev"
Cohesion: 0.17
Nodes (12): require-dev, fakerphp/faker, larastan/larastan, laravel/pail, laravel/pao, laravel/pint, laravel/sail, mockery/mockery (+4 more)

### Community 87 - "updates"
Cohesion: 0.17
Nodes (11): default-days, patterns, github-actions, interval, updates, cooldown, directory, groups (+3 more)

### Community 88 - "SecurityTest.php"
Cohesion: 0.21
Nodes (4): {closure#1}(), {closure#1}(), {closure#2}(), SecurityTest

### Community 89 - "NavMain.vue"
Cohesion: 0.25
Nodes (3): Props, { isCurrentUrl }, NavItem

### Community 91 - "Erste Schritte"
Cohesion: 0.29
Nodes (6): Als App auf den Home-Bildschirm, Anmelden, Die erste Notiz, Die Seitenleiste, Die Startseite, Erste Schritte

### Community 92 - "ConnectorTest.php"
Cohesion: 0.21
Nodes (4): {closure#1}(), {closure#3}(), {closure#5}(), connectedClient()

### Community 94 - "require"
Cohesion: 0.20
Nodes (10): require, inertiajs/inertia-laravel, laravel/chisel, laravel/fortify, laravel/framework, laravel/mcp, laravel/passport, laravel/tinker (+2 more)

### Community 95 - "Galaxie"
Cohesion: 0.22
Nodes (8): Antippen, Bewegen und zoomen, Galaxie, Ordner zuklappen, Per Sprache oder über Claude, Suchen, Verbundene Notizen, Was du siehst

### Community 96 - "Konto und Sicherheit"
Cohesion: 0.29
Nodes (6): Claude verbinden, Darstellung, Datenschutz, Konto und Sicherheit, Profil, Sicherheit

### Community 97 - "Ordner"
Cohesion: 0.29
Nodes (6): Anlegen, Löschen, Name und Farbe, Ordner, Unterordner, Zählung

### Community 99 - "TransferTest.php"
Cohesion: 0.18
Nodes (10): {closure#10}(), {closure#11}(), {closure#3}(), {closure#4}(), {closure#6}(), {closure#7}(), {closure#8}(), {closure#9}() (+2 more)

### Community 100 - "Collapsible.vue"
Cohesion: 0.22
Nodes (5): emits, forwarded, props, props, props

### Community 102 - "useCurrentUrl.ts"
Cohesion: 0.33
Nodes (8): currentUrlReactive, page, useCurrentUrl(), isCurrentOrParentUrl(), isCurrentUrl(), whenCurrentUrl(), UseCurrentUrlReturn, toUrl()

### Community 103 - "FolderDialog.vue"
Cohesion: 0.19
Nodes (11): color, customColor, formAction, open, props, title, props, style (+3 more)

### Community 104 - "NotesServerTest.php"
Cohesion: 0.10
Nodes (11): NotesServer, GetBoard, ListFolders, SearchNotes, audiNotes(), {closure#1}(), {closure#2}(), {closure#3}() (+3 more)

### Community 105 - "Administration"
Cohesion: 0.33
Nodes (5): Admin-Rechte und Registrierung, Administration, Backups, Claude-Connector auf dem Server, Updates per Knopfdruck

### Community 106 - "config"
Cohesion: 0.29
Nodes (7): pestphp/pest-plugin, php-http/discovery, config, allow-plugins, optimize-autoloader, preferred-install, sort-packages

### Community 107 - "scripts"
Cohesion: 0.29
Nodes (7): scripts, build, build:ssr, check, check:fix, dev, types:check

### Community 109 - "0001_01_01_000002_create_jobs_table.php"
Cohesion: 0.33
Nodes (3): {closure#1}(), {closure#2}(), {closure#3}()

### Community 110 - "AvatarFallback.vue"
Cohesion: 0.25
Nodes (4): props, delegatedProps, props, props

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

### Community 128 - "SidebarMenuSkeleton.vue"
Cohesion: 0.25
Nodes (4): props, width, props, SkeletonProps

### Community 133 - "AppContent.vue"
Cohesion: 0.22
Nodes (5): className, Props, props, Props, AppVariant

### Community 134 - "Regeln"
Cohesion: 0.14
Nodes (10): NotesFormat, Themes, Arbeitsweise, Befehle, CLAUDE.md – Notes, graphify, Regeln, Stack (+2 more)

### Community 156 - "Import & Export"
Cohesion: 0.40
Nodes (4): Dateiformat, Exportieren, Import & Export, Importieren

### Community 157 - "Verschieben und Ordnen"
Cohesion: 0.40
Nodes (4): Drag & Drop, Verschieben-Dialog, Verschieben und Ordnen, Überordner erstellen

### Community 161 - "NavUser.vue"
Cohesion: 0.25
Nodes (3): { isMobile, state }, page, user

### Community 162 - "SheetContent.vue"
Cohesion: 0.22
Nodes (7): delegatedProps, emits, forwarded, props, SheetContentProps, delegatedProps, props

### Community 165 - "Alert.vue"
Cohesion: 0.38
Nodes (4): props, props, alertVariants, AlertVariants

### Community 167 - "Note"
Cohesion: 0.12
Nodes (11): {closure#2}(), {closure#2}(), {closure#1}(), {closure#4}(), {closure#4}(), {closure#1}(), {closure#2}(), Note (+3 more)

### Community 168 - "0001_01_01_000000_create_users_table.php"
Cohesion: 0.33
Nodes (3): {closure#1}(), {closure#2}(), {closure#3}()

### Community 169 - "Button.vue"
Cohesion: 0.50
Nodes (4): Props, props, buttonVariants, ButtonVariants

### Community 170 - "app.ts"
Cohesion: 0.28
Nodes (5): { title = '', description = '' }, initializeFlashToast(), Appearance, FlashToast, ResolvedAppearance

### Community 172 - "Dialog.vue"
Cohesion: 0.50
Nodes (3): emits, forwarded, props

### Community 173 - "DialogTitle.vue"
Cohesion: 0.50
Nodes (3): delegatedProps, forwardedProps, props

## Knowledge Gaps
- **63 thin communities (<3 nodes) omitted from report** — run `graphify query` to explore isolated nodes.

## Suggested Questions
_Questions this graph is uniquely positioned to answer:_

- **Why does `Regeln` connect `Regeln` to `Folder`, `ParseVoiceCommand`, `Controller`, `NotesKnowledge`, `Board`, `WriteTool`, `User`, `PerformVoiceAction`, `Note`, `galaxyScene.ts`, `noteEditor.ts`, `RemoteTest.php`, `ServerTasks`, `Illuminate\Http\Request`, `GalaxyScene`, `performStep`, `NoteHtml`, `RegistrationTest.php`?**
  _High betweenness centrality (0.424) - this node is a cross-community bridge._
- **Should `Folder` be split into smaller, more focused modules?**
  _Cohesion score 0.09619450317124736 - nodes in this community are weakly interconnected._
- **Why does `vue` connect `sidebar/index.ts` to `SidebarMenuSkeleton.vue`, `reka-ui`, `AppContent.vue`, `Login.vue`, `@vueuse/core`, `GalaxyView.vue`, `Edit.vue`, `EditorToolbar.vue`, `VoiceCommand.vue`, `useAppearance.ts`, `DialogContent.vue`, `boards/Show.vue`, `FolderDialog.vue`, `SelectContent.vue`, `@lucide/vue`, `Sidebar.vue`, `notes/Index.vue`, `TwoFactorSetupModal.vue`, `dependencies`, `NavUser.vue`, `SheetContent.vue`, `Connector.vue`, `Alert.vue`, `package.json`, `Button.vue`, `InputOTPSlot.vue`, `transfer/Index.vue`, `DialogTitle.vue`, `types/index.ts`, `@inertiajs/vue3`, `SidebarProvider.vue`, `AppSidebar.vue`, `ParagraphReorder.vue`, `dragMove.ts`, `galaxyScene.ts`, `Appearance.vue`, `Security.vue`, `System.vue`, `@inertiajs/vue3`, `TooltipContent.vue`, `UserInfo.vue`, `useCurrentUrl.ts`, `FolderDialog.vue`, `AvatarFallback.vue`?**
  _High betweenness centrality (0.219) - this node is a cross-community bridge._
- **Should `reka-ui` be split into smaller, more focused modules?**
  _Cohesion score 0.05102040816326531 - nodes in this community are weakly interconnected._
- **Why does `User` connect `User` to `Folder`, `ParseVoiceCommand`, `Board`, `ThemeTest.php`, `Illuminate\Foundation\Http\FormRequest`, `FolderTest.php`, `Illuminate\Contracts\JsonSchema\JsonSchema`, `RemoteTest.php`, `Illuminate\Support\Str`, `BoardController.php`, `SystemTest.php`, `RemoteCommand`, `BoardTest.php`, `PerformVoiceAction.php`, `UserFactory.php`, `NoteTest.php`, `NotesKnowledge`, `FortifyServiceProvider`, `GalaxyTest.php`, `Note`, `TestCase`, `App\Http\Controllers\Transfer\TransferController`, `WriteToolsTest.php`, `Illuminate\Database\Eloquent\Factories\Factory`, `VoiceWriteTest.php`, `now`, `PasswordResetTest.php`, `Illuminate\Database\Eloquent\Relations\BelongsTo`, `Inertia\Inertia`, `Laravel\Fortify\Features`, `PerformVoiceAction`, `ParseVoiceCommand.php`, `SecurityTest.php`, `ConnectorTest.php`, `TransferTest.php`, `WriteTool`, `NotesServerTest.php`, `DatabaseSeeder.php`?**
  _High betweenness centrality (0.166) - this node is a cross-community bridge._
- **Should `Illuminate\Foundation\Http\FormRequest` be split into smaller, more focused modules?**
  _Cohesion score 0.08170731707317073 - nodes in this community are weakly interconnected._
- **Should `Login.vue` be split into smaller, more focused modules?**
  _Cohesion score 0.07706766917293233 - nodes in this community are weakly interconnected._