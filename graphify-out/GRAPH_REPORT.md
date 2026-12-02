# Graph Report - notes  (2026-12-02)

## Corpus Check
- 452 files · ~123,855 words
- Verdict: corpus is large enough that graph structure adds value.
- Unclassified: 31 file(s) not represented in the graph (top: (none) 17, .service 4, .conf 2)

## Summary
- 2995 nodes · 6115 edges · 183 communities (122 shown, 61 thin omitted)
- Extraction: 96% EXTRACTED · 4% INFERRED · 0% AMBIGUOUS · INFERRED: 238 edges (avg confidence: 0.87)
- Token cost: 0 input · 0 output

## Graph Freshness
- Built from commit: `f6bcacc0`
- Run `git rev-parse HEAD` and compare to check if the graph is stale.
- Run `graphify update .` after code changes (no API cost).

## Community Hubs (Navigation)
- Folder
- ParseVoiceCommand
- Board
- reka-ui
- Illuminate\Foundation\Http\FormRequest
- button/index.ts
- lib/utils.ts
- @vueuse/core
- GalaxyView.vue
- Edit.vue
- Illuminate\Contracts\JsonSchema\JsonSchema
- EditorToolbar.vue
- VoiceCommand.vue
- useAppearance.ts
- app.ts
- boards/Show.vue
- SystemTest.php
- FolderDialog.vue
- SelectContent.vue
- VoiceWriteTest.php
- devDependencies
- CommandPalette.vue
- App\Support\NoteHtml
- vue
- AppSidebarLayout.vue
- Sidebar.vue
- boardRouting.ts
- notes/Index.vue
- BoardTest.php
- @inertiajs/vue3
- NotesKnowledge
- dependencies
- NoteList.vue
- User
- ClaudeFolderTest.php
- with
- PasswordResetTest
- package.json
- InputOTPSlot.vue
- transfer/Index.vue
- Notes auf den Server bringen
- compilerOptions
- ServerTasks
- Illuminate\Http\Request
- bootstrap/app.php
- @inertiajs/vue3
- Illuminate\Database\Eloquent\Factories\Factory
- SidebarProvider.vue
- AppServiceProvider.php
- RegistrationTest.php
- AppSidebar.vue
- Breadcrumbs.vue
- GalaxyScene
- vite.config.ts
- now
- TestCase
- ParagraphReorder.vue
- App\Mcp\Tools\ShowInApp
- System.vue
- dragMove.ts
- Note
- NoteTypes
- Appearance.vue
- @inertiajs/vue3
- aliases
- App\Models\Folder
- Illuminate\Database\Schema\Blueprint
- @lucide/vue
- PerformVoiceAction
- AvatarFallback.vue
- SidebarMenuSkeleton.vue
- @inertiajs/vue3
- Sprachbefehle
- TooltipContent.vue
- Notizen schreiben
- Claude verbinden
- scripts
- AuthenticationTest
- Note.php
- Welcome.vue
- UserInfo.vue
- Pinwände
- composer.json
- require-dev
- updates
- Controller
- LinkPreview
- Connector.vue
- Erste Schritte
- ConnectorTest.php
- App\Models\Folder
- require
- Galaxie
- Konto und Sicherheit
- Ordner
- Illuminate\Database\Migrations\Migration
- gridPath
- 2026_12_09_000001_add_template_to_folders.php
- WriteToolsTest.php
- galaxyScene.ts
- SheetContent.vue
- NotesServerTest.php
- Administration
- config
- scripts
- linkPreview.ts
- Illuminate\Support\Str
- LoadHandbook
- 2026_12_06_000001_add_claude_permissions_and_remote_commands.php
- install-server.sh
- psr-4
- laravel
- 0001_01_01_000001_create_cache_table.php
- NoteTypeTest.php
- sendJson
- 2026_11_27_000001_add_is_admin_to_users_table.php
- 2026_11_30_000001_create_folders_and_notes_tables.php
- 2026_12_01_000001_add_custom_title_to_notes_table.php
- Illuminate\Support\Facades\Schema
- PerformVoiceAction.php
- RemoteControl
- global.d.ts
- 2026_12_05_000001_add_theme_to_users_table.php
- DatabaseSeeder.php
- ExportNotes
- NotesServer.php
- pnpm-workspace.yaml
- ImportNotes.php
- Roadmap
- Import & Export
- Verschieben und Ordnen
- Suchen
- SecurityTest.php
- galaxy/Index.vue
- vue-sonner
- Alert.vue
- Inertia\Response
- 2026_12_08_000001_add_galaxy_board.php
- SaveFolder
- clsx
- 2026_12_03_000001_create_boards_tables.php
- MarkdownNoteTest.php
- 0001_01_01_000002_create_jobs_table.php
- BoardRequest
- 2026_12_04_000003_create_oauth_refresh_tokens_table.php
- 2025_08_14_170933_add_two_factor_columns_to_users_table.php
- 2026_12_11_000001_add_markdown_to_notes.php
- 2026_12_04_000001_create_oauth_auth_codes_table.php
- 2026_12_04_000005_create_oauth_device_codes_table.php
- 2026_12_12_000001_add_type_to_notes.php
- .titleFrom
- DialogContent.vue
- Dialog.vue
- Button.vue

## God Nodes (most connected - your core abstractions)
1. `vue` - 144 edges
2. `User` - 103 edges
3. `cn()` - 94 edges
4. `reka-ui` - 78 edges
5. `Note` - 76 edges
6. `@inertiajs/vue3` - 60 edges
7. `@lucide/vue` - 57 edges
8. `Regeln` - 53 edges
9. `Folder` - 48 edges
10. `@vueuse/core` - 46 edges

## Surprising Connections (you probably didn't know these)
- `Notizen mit Typ und Eigenschaften` --references--> `NoteTypes`  [INFERRED]
  ROADMAP.md → app/Support/NoteTypes.php
- `Komfort` --references--> `NoteHtml`  [INFERRED]
  ROADMAP.md → app/Support/NoteHtml.php
- `Regeln` --references--> `ParseVoiceCommand`  [INFERRED]
  CLAUDE.md → app/Actions/Remote/ParseVoiceCommand.php
- `Regeln` --references--> `NoteTypes`  [INFERRED]
  CLAUDE.md → app/Support/NoteTypes.php
- `Regeln` --references--> `SaveFolder`  [INFERRED]
  CLAUDE.md → app/Actions/Folders/SaveFolder.php

## Import Cycles
- 2-file cycle: `resources/js/components/ui/badge/Badge.vue -> resources/js/components/ui/badge/index.ts -> resources/js/components/ui/badge/Badge.vue`
- 2-file cycle: `resources/js/components/ui/alert/Alert.vue -> resources/js/components/ui/alert/index.ts -> resources/js/components/ui/alert/Alert.vue`
- 2-file cycle: `resources/js/components/ui/button/Button.vue -> resources/js/components/ui/button/index.ts -> resources/js/components/ui/button/Button.vue`
- 3-file cycle: `resources/js/components/ui/sidebar/SidebarMenuButton.vue -> resources/js/components/ui/sidebar/SidebarMenuButtonChild.vue -> resources/js/components/ui/sidebar/index.ts -> resources/js/components/ui/sidebar/SidebarMenuButton.vue`

## Communities (183 total, 61 thin omitted)

### Community 0 - "Folder"
Cohesion: 0.14
Nodes (8): {closure#1}(), {closure#1}(), WrapInNewFolder, {closure#2}(), {closure#3}(), FolderController, {closure#2}(), Folder

### Community 1 - "ParseVoiceCommand"
Cohesion: 0.07
Nodes (18): {closure#1}(), {closure#2}(), {closure#5}(), {closure#6}(), {closure#7}(), ParseVoiceCommand, {closure#10}(), {closure#11}() (+10 more)

### Community 2 - "Board"
Cohesion: 0.16
Nodes (7): {closure#5}(), {closure#1}(), BoardController, {closure#1}(), LinkNotes, {closure#1}(), Board

### Community 3 - "reka-ui"
Cohesion: 0.04
Nodes (41): reka-ui, emits, forwarded, props, props, props, emits, forwarded (+33 more)

### Community 4 - "Illuminate\Foundation\Http\FormRequest"
Cohesion: 0.10
Nodes (7): ResetUserPassword, PasswordValidationRules, FolderRequest, WrapFolderRequest, PasswordUpdateRequest, ProfileDeleteRequest, TwoFactorAuthenticationRequest

### Community 5 - "button/index.ts"
Cohesion: 0.06
Nodes (17): @laravel/passkeys, emit, name, { register, isLoading, error, isSupported }, showForm, Props, props, { verify, isLoading, error, isSupported } (+9 more)

### Community 6 - "lib/utils.ts"
Cohesion: 0.07
Nodes (25): props, props, props, props, props, props, props, props (+17 more)

### Community 8 - "@vueuse/core"
Cohesion: 0.05
Nodes (36): @vueuse/core, delegatedProps, forwardedProps, props, delegatedProps, forwardedProps, props, delegatedProps (+28 more)

### Community 9 - "GalaxyView.vue"
Cohesion: 0.04
Nodes (47): autoRotate, bornAfter(), card, choose(), collapsed, container, dayLabel(), expandTo() (+39 more)

### Community 10 - "Edit.vue"
Cohesion: 0.05
Nodes (44): editorText(), cleanTitle(), firstLine(), boardHref, body, confirmDelete, deleting, dirty() (+36 more)

### Community 11 - "Illuminate\Contracts\JsonSchema\JsonSchema"
Cohesion: 0.16
Nodes (6): ClaudeContext, GetNote, ListBoards, ListNotes, SearchNotes, ShowInApp

### Community 12 - "EditorToolbar.vue"
Cohesion: 0.07
Nodes (32): checklist, copySelection(), cursorPlaced, dictating, emit, formatButtons, formatOpen, insertDictated() (+24 more)

### Community 13 - "VoiceCommand.vue"
Cohesion: 0.06
Nodes (56): busy, cancel(), canListen, Choice, choices, choose(), close(), collapse() (+48 more)

### Community 14 - "useAppearance.ts"
Cohesion: 0.21
Nodes (14): { appearance, updateAppearance }, tabs, appearance, getStoredAppearance(), handleSystemThemeChange(), initializeTheme(), LIGHT_ONLY_THEMES, mediaQuery() (+6 more)

### Community 15 - "app.ts"
Cohesion: 0.28
Nodes (5): { title = '', description = '' }, initializeFlashToast(), Appearance, FlashToast, ResolvedAppearance

### Community 16 - "boards/Show.vue"
Cohesion: 0.07
Nodes (33): backHref, BoardLink, bringToFront(), byId, Card, cards, clampScale(), computeRoutes() (+25 more)

### Community 17 - "SystemTest.php"
Cohesion: 0.10
Nodes (4): CreateNewUser, {closure#5}(), {closure#12}(), {closure#14}()

### Community 18 - "FolderDialog.vue"
Cohesion: 0.08
Nodes (29): formAction, open, props, emit, open, passwordInput, color, customColor (+21 more)

### Community 19 - "SelectContent.vue"
Cohesion: 0.06
Nodes (19): emits, forwarded, props, delegatedProps, emits, forwarded, props, props (+11 more)

### Community 20 - "VoiceWriteTest.php"
Cohesion: 0.32
Nodes (15): {closure#1}(), {closure#10}(), {closure#11}(), {closure#12}(), {closure#13}(), {closure#2}(), {closure#3}(), {closure#4}() (+7 more)

### Community 21 - "devDependencies"
Cohesion: 0.15
Nodes (13): devDependencies, concurrently@^10.0.3, @types/node@^22.13.5, @types/three@0.187.0, typescript@^5.2.2, vite@npm:@voidzero-dev/vite-plus-core@1.4.0, vue-tsc@^3.3.13, concurrently (+5 more)

### Community 22 - "CommandPalette.vue"
Cohesion: 0.08
Nodes (14): active, choose(), commands, found, go(), Item, items, onKey() (+6 more)

### Community 23 - "App\Support\NoteHtml"
Cohesion: 0.10
Nodes (15): {closure#1}(), {closure#1}(), NoteHtml, {closure#2}(), {closure#1}(), {closure#3}(), {closure#6}(), {closure#1}() (+7 more)

### Community 24 - "vue"
Cohesion: 0.05
Nodes (29): vue, sidebarMenuButtonVariants, SidebarMenuButtonVariants, props, props, props, props, props (+21 more)

### Community 25 - "AppSidebarLayout.vue"
Cohesion: 0.15
Nodes (6): className, Props, props, Props, Props, AppVariant

### Community 26 - "Sidebar.vue"
Cohesion: 0.09
Nodes (15): emits, forwarded, props, props, delegatedProps, props, props, props (+7 more)

### Community 27 - "boardRouting.ts"
Cohesion: 0.13
Nodes (25): anchor(), Bezier, bezierAt(), catmullRom(), center(), densify(), hits(), inflate() (+17 more)

### Community 28 - "notes/Index.vue"
Cohesion: 0.04
Nodes (33): props, style, blockers(), expanded, page, props, creating, HIDDEN_ON (+25 more)

### Community 30 - "@inertiajs/vue3"
Cohesion: 0.09
Nodes (13): { hasSetupData, clearTwoFactorAuthData }, Props, showSetupModal, isRecoveryCodesVisible, recoveryCodeSectionRef, { recoveryCodesList, fetchRecoveryCodes, errors }, errors, hasSetupData (+5 more)

### Community 32 - "NotesKnowledge"
Cohesion: 0.19
Nodes (5): {closure#2}(), NotesKnowledge, {closure#4}(), {closure#1}(), {closure#2}()

### Community 33 - "dependencies"
Cohesion: 0.07
Nodes (28): dependencies, class-variance-authority@^0.7.1, @fontsource/instrument-sans@^5.3.0, @fontsource-variable/bricolage-grotesque@^5.3.0, @inertiajs/vue3@^3.0.0, @laravel/passkeys@^0.2.0, @lucide/vue@^1.17.0, reka-ui@^2.9.8 (+20 more)

### Community 34 - "NoteList.vue"
Cohesion: 0.29
Nodes (7): formatListDate(), formatLongDate(), long, short, startOfDay(), time, weekday

### Community 36 - "User"
Cohesion: 0.11
Nodes (4): {closure#2}(), User, BoardPolicy, FolderPolicy

### Community 37 - "ClaudeFolderTest.php"
Cohesion: 0.26
Nodes (8): {closure#1}(), {closure#2}(), {closure#4}(), {closure#5}(), {closure#6}(), {closure#7}(), instructionsFor(), {closure#9}()

### Community 38 - "with"
Cohesion: 0.10
Nodes (20): runs-on, steps, jobs, ci, name, on, pull_request, push (+12 more)

### Community 39 - "PasswordResetTest"
Cohesion: 0.12
Nodes (3): PasswordResetTest, TwoFactorChallengeTest, VerificationNotificationTest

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

### Community 45 - "ServerTasks"
Cohesion: 0.17
Nodes (4): SystemController, ServerTasks, Später, {closure#1}()

### Community 46 - "Illuminate\Http\Request"
Cohesion: 0.08
Nodes (16): ConnectorController, {closure#2}(), HandleInertiaRequests, {closure#1}(), {closure#10}(), {closure#2}(), {closure#3}(), {closure#4}() (+8 more)

### Community 47 - "bootstrap/app.php"
Cohesion: 0.10
Nodes (3): EnsureAdmin, HandleAppearance, IntendedRedirect

### Community 48 - "@inertiajs/vue3"
Cohesion: 0.07
Nodes (16): Props, props, uniqueErrors, code, { copy, copied }, isOpen, modalConfig, pinInputContainerRef (+8 more)

### Community 49 - "Illuminate\Database\Eloquent\Factories\Factory"
Cohesion: 0.09
Nodes (5): BoardFactory, FolderFactory, NoteFactory, {closure#2}(), UserFactory

### Community 50 - "SidebarProvider.vue"
Cohesion: 0.16
Nodes (15): emits, isMobile, open, openMobile, props, setOpen(), setOpenMobile(), state (+7 more)

### Community 51 - "AppServiceProvider.php"
Cohesion: 0.14
Nodes (4): AppServiceProvider, {closure#1}(), {closure#2}(), FortifyServiceProvider

### Community 53 - "AppSidebar.vue"
Cohesion: 0.07
Nodes (23): activeId, activePath, isAdmin, { isCurrentUrl, isCurrentOrParentUrl }, openPalette(), page, { setOpenMobile }, showFolderDialog (+15 more)

### Community 54 - "Breadcrumbs.vue"
Cohesion: 0.17
Nodes (3): Props, { breadcrumbs = [] }, BreadcrumbItem

### Community 56 - "vite.config.ts"
Cohesion: 0.15
Nodes (12): @inertiajs/vite@^3.0.0, laravel-vite-plugin@^3.0.0, @laravel/vite-plugin-wayfinder@^0.1.3, @tailwindcss/vite@^4.1.11, vite-plus@1.4.0, @vitejs/plugin-vue@^6.0.0, @inertiajs/vite, laravel-vite-plugin (+4 more)

### Community 57 - "now"
Cohesion: 0.16
Nodes (4): {closure#1}(), {closure#2}(), EmailVerificationTest, {closure#1}()

### Community 58 - "TestCase"
Cohesion: 0.14
Nodes (5): {closure#1}(), PasswordConfirmationTest, ExampleTest, ProfileUpdateTest, TestCase

### Community 59 - "ParagraphReorder.vue"
Cohesion: 0.09
Nodes (27): @tiptap/core@3.33.1, @tiptap/core, autoScroll(), changed, draggingKey, emit, { groups, gaps }, Item (+19 more)

### Community 61 - "System.vue"
Cohesion: 0.12
Nodes (8): busy, data, Payload, percent, props, savingRegistration, stateLabel, UpdateStatus

### Community 62 - "dragMove.ts"
Cohesion: 0.23
Nodes (13): attach(), cancelPress(), autoScroll(), begin(), DragElement, DragSource, findTarget(), finish() (+5 more)

### Community 63 - "Note"
Cohesion: 0.06
Nodes (17): NotesFormat, {closure#2}(), GalaxyController, {closure#1}(), {closure#4}(), PaletteController, {closure#2}(), Note (+9 more)

### Community 64 - "NoteTypes"
Cohesion: 0.14
Nodes (3): NoteRequest, {closure#1}(), NoteTypes

### Community 65 - "Appearance.vue"
Cohesion: 0.21
Nodes (9): applyTheme(), initializeThemes(), isLightOnly(), ThemeId, THEMES, choose(), current, page (+1 more)

### Community 66 - "@inertiajs/vue3"
Cohesion: 0.13
Nodes (7): Props, Props, props, Auth, Passkey, TwoFactorConfigContent, User

### Community 67 - "aliases"
Cohesion: 0.12
Nodes (15): aliases, components, composables, lib, ui, utils, iconLibrary, $schema (+7 more)

### Community 68 - "App\Models\Folder"
Cohesion: 0.09
Nodes (15): {closure#3}(), {closure#4}(), {closure#6}(), {closure#7}(), {closure#8}(), {closure#9}(), {closure#1}(), {closure#2}() (+7 more)

### Community 69 - "Illuminate\Database\Schema\Blueprint"
Cohesion: 0.15
Nodes (9): {closure#1}(), {closure#2}(), {closure#3}(), {closure#1}(), {closure#3}(), {closure#5}(), {closure#6}(), {closure#1}() (+1 more)

### Community 70 - "@lucide/vue"
Cohesion: 0.07
Nodes (20): @lucide/vue, delegatedProps, emits, forwarded, props, delegatedProps, emits, forwarded (+12 more)

### Community 72 - "AvatarFallback.vue"
Cohesion: 0.25
Nodes (4): props, delegatedProps, props, props

### Community 73 - "SidebarMenuSkeleton.vue"
Cohesion: 0.25
Nodes (4): props, width, props, SkeletonProps

### Community 74 - "@inertiajs/vue3"
Cohesion: 0.12
Nodes (13): @inertiajs/vue3, Props, Chapter, props, query, results, snippet(), terms (+5 more)

### Community 75 - "Sprachbefehle"
Cohesion: 0.17
Nodes (11): Anlegen, schreiben und ändern, Auch über Claude, Datenschutz, Diktieren in einer Notiz, Gut zu wissen, Mehrere Befehle in einem Satz, Nur in der Galaxie, So geht's (+3 more)

### Community 76 - "TooltipContent.vue"
Cohesion: 0.14
Nodes (9): emits, forwarded, props, delegatedProps, emits, forwarded, props, props (+1 more)

### Community 77 - "Notizen schreiben"
Cohesion: 0.12
Nodes (16): Absätze umsortieren, Als Markdown interpretieren, Anheften, Automatisches Speichern, Checklisten, Formatieren, Links mit Vorschau, Notizen schreiben (+8 more)

### Community 78 - "Claude verbinden"
Cohesion: 0.18
Nodes (10): Claude verbinden, Der Claude-Ordner – was Claude immer wissen soll, Die Werkzeuge im Überblick, Einrichten, In der offenen App zeigen, Notizen verbinden lassen, Sicherheit, Verbindung trennen (+2 more)

### Community 79 - "scripts"
Cohesion: 0.15
Nodes (13): scripts, ci:check, dev, lint, lint:check, post-autoload-dump, post-create-project-cmd, post-root-package-install (+5 more)

### Community 81 - "Note.php"
Cohesion: 0.12
Nodes (5): {closure#2}(), {closure#3}(), {closure#4}(), {closure#1}(), {closure#2}()

### Community 82 - "Welcome.vue"
Cohesion: 0.09
Nodes (15): Props, page, DemoFolder, DemoNote, demoTree, features, openFolders, outlook (+7 more)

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

### Community 88 - "Controller"
Cohesion: 0.12
Nodes (5): Controller, ProfileController, SecurityController, ThemeController, Themes

### Community 89 - "LinkPreview"
Cohesion: 0.16
Nodes (7): {closure#1}(), LinkPreview, {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), previewWith()

### Community 90 - "Connector.vue"
Cohesion: 0.20
Nodes (6): App, busy, copied, disconnecting, props, savingRights

### Community 91 - "Erste Schritte"
Cohesion: 0.29
Nodes (6): Als App auf den Home-Bildschirm, Anmelden, Die erste Notiz, Die Seitenleiste, Die Startseite, Erste Schritte

### Community 92 - "ConnectorTest.php"
Cohesion: 0.19
Nodes (4): {closure#1}(), {closure#3}(), {closure#5}(), connectedClient()

### Community 93 - "App\Models\Folder"
Cohesion: 0.13
Nodes (7): {closure#1}(), {closure#3}(), {closure#10}(), {closure#5}(), {closure#8}(), {closure#9}(), NoteController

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
Cohesion: 0.17
Nodes (9): NotesServer, {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), {closure#6}(), {closure#7}() (+1 more)

### Community 102 - "galaxyScene.ts"
Cohesion: 0.10
Nodes (23): advance(), ageGlow(), buildLayout(), cloudRadius(), CORE_HOLE, FolderNode, G_NOTES, GalaxyLayout (+15 more)

### Community 103 - "SheetContent.vue"
Cohesion: 0.22
Nodes (7): delegatedProps, emits, forwarded, props, SheetContentProps, delegatedProps, props

### Community 104 - "NotesServerTest.php"
Cohesion: 0.16
Nodes (8): GetBoard, audiNotes(), {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), {closure#6}()

### Community 105 - "Administration"
Cohesion: 0.33
Nodes (5): Admin-Rechte und Registrierung, Administration, Backups, Claude-Connector auf dem Server, Updates per Knopfdruck

### Community 106 - "config"
Cohesion: 0.29
Nodes (7): pestphp/pest-plugin, php-http/discovery, config, allow-plugins, optimize-autoloader, preferred-install, sort-packages

### Community 107 - "scripts"
Cohesion: 0.29
Nodes (7): scripts, build, build:ssr, check, check:fix, dev, types:check

### Community 108 - "linkPreview.ts"
Cohesion: 0.18
Nodes (10): fetchLinkPreview(), firstUrl(), LinkPreview, loneUrl(), addLinkPreview(), chooseLink(), editor, loadLinkItems() (+2 more)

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

### Community 117 - "NoteTypeTest.php"
Cohesion: 0.24
Nodes (5): {closure#1}(), {closure#5}(), {closure#6}(), {closure#8}(), person()

### Community 118 - "sendJson"
Cohesion: 0.22
Nodes (10): sendJson(), xsrfToken(), connect(), finishGesture(), onPointerDown(), onPointerUp(), openNote(), pinchStart() (+2 more)

### Community 125 - "global.d.ts"
Cohesion: 0.13
Nodes (14): @inertiajs/core, InertiaConfig, vite/client, ImportMeta, ImportMetaEnv, vue, ComponentCustomProperties, GlobalDirectives (+6 more)

### Community 155 - "Roadmap"
Cohesion: 0.22
Nodes (8): Danach, Galaxie, Grundlagen, Komfort, Notizen mit Typ und Eigenschaften, Roadmap, Verknüpfen, Wissen schnell reinbekommen

### Community 156 - "Import & Export"
Cohesion: 0.40
Nodes (4): Dateiformat, Exportieren, Import & Export, Importieren

### Community 157 - "Verschieben und Ordnen"
Cohesion: 0.40
Nodes (4): Drag & Drop, Verschieben-Dialog, Verschieben und Ordnen, Überordner erstellen

### Community 158 - "Suchen"
Cohesion: 0.50
Nodes (3): Befehlspalette (Strg + K), So funktioniert die Suche, Suchen

### Community 159 - "SecurityTest.php"
Cohesion: 0.21
Nodes (4): {closure#1}(), {closure#1}(), {closure#2}(), SecurityTest

### Community 160 - "galaxy/Index.vue"
Cohesion: 0.29
Nodes (5): GalaxyFolder, GalaxyNote, onAppCommand(), props, version

### Community 161 - "vue-sonner"
Cohesion: 0.67
Nodes (3): vue-sonner@^2.0.0, vue-sonner, moveTo()

### Community 163 - "Alert.vue"
Cohesion: 0.16
Nodes (10): class-variance-authority, props, props, props, alertVariants, AlertVariants, delegatedProps, props (+2 more)

### Community 165 - "Inertia\Response"
Cohesion: 0.10
Nodes (4): BoardList, LinkPreviewController, ShareController, {closure#1}()

### Community 166 - "2026_12_08_000001_add_galaxy_board.php"
Cohesion: 0.40
Nodes (3): {closure#1}(), {closure#2}(), up()

### Community 167 - "SaveFolder"
Cohesion: 0.33
Nodes (3): DeleteFolder, SaveFolder, CreateFolder

### Community 168 - "clsx"
Cohesion: 0.33
Nodes (4): clsx@^2.1.1, tailwindcss@^4.1.1, clsx, tailwindcss

### Community 169 - "2026_12_03_000001_create_boards_tables.php"
Cohesion: 0.33
Nodes (3): {closure#1}(), {closure#2}(), {closure#3}()

### Community 170 - "MarkdownNoteTest.php"
Cohesion: 0.09
Nodes (10): CreateNote, DeleteFolder, DeleteNote, UpdateNote, WriteTool, {closure#11}(), {closure#5}(), {closure#8}() (+2 more)

### Community 171 - "0001_01_01_000002_create_jobs_table.php"
Cohesion: 0.33
Nodes (3): {closure#1}(), {closure#2}(), {closure#3}()

### Community 180 - "DialogContent.vue"
Cohesion: 0.25
Nodes (6): delegatedProps, emits, forwarded, props, delegatedProps, props

### Community 181 - "Dialog.vue"
Cohesion: 0.50
Nodes (3): emits, forwarded, props

### Community 183 - "Button.vue"
Cohesion: 0.67
Nodes (3): Props, props, ButtonVariants

## Knowledge Gaps
- **61 thin communities (<3 nodes) omitted from report** — run `graphify query` to explore isolated nodes.

## Suggested Questions
_Questions this graph is uniquely positioned to answer:_

- **Why does `Regeln` connect `Note` to `ExportNotes`, `ParseVoiceCommand`, `Board`, `VoiceCommand.vue`, `SystemTest.php`, `App\Support\NoteHtml`, `NotesKnowledge`, `galaxy/Index.vue`, `User`, `Inertia\Response`, `ClaudeFolderTest.php`, `SaveFolder`, `MarkdownNoteTest.php`, `ServerTasks`, `RegistrationTest.php`, `GalaxyScene`, `ParagraphReorder.vue`, `NoteTypes`, `PerformVoiceAction`, `Controller`, `WriteToolsTest.php`, `galaxyScene.ts`, `RemoteControl`?**
  _High betweenness centrality (0.404) - this node is a cross-community bridge._
- **Are the 2 inferred relationships involving `Note` (e.g. with `.store()` and `.createClaudeFolder()`) actually correct?**
  _`Note` has 2 INFERRED edges - model-reasoned connections that need verification._
- **Should `Folder` be split into smaller, more focused modules?**
  _Cohesion score 0.14393939393939395 - nodes in this community are weakly interconnected._
- **Why does `vue` connect `vue` to `reka-ui`, `button/index.ts`, `lib/utils.ts`, `@vueuse/core`, `GalaxyView.vue`, `Edit.vue`, `EditorToolbar.vue`, `VoiceCommand.vue`, `useAppearance.ts`, `boards/Show.vue`, `FolderDialog.vue`, `SelectContent.vue`, `CommandPalette.vue`, `AppSidebarLayout.vue`, `Sidebar.vue`, `notes/Index.vue`, `@inertiajs/vue3`, `galaxy/Index.vue`, `dependencies`, `Alert.vue`, `package.json`, `InputOTPSlot.vue`, `transfer/Index.vue`, `@inertiajs/vue3`, `SidebarProvider.vue`, `DialogContent.vue`, `AppSidebar.vue`, `Button.vue`, `ParagraphReorder.vue`, `System.vue`, `dragMove.ts`, `Appearance.vue`, `@lucide/vue`, `AvatarFallback.vue`, `SidebarMenuSkeleton.vue`, `@inertiajs/vue3`, `TooltipContent.vue`, `Welcome.vue`, `UserInfo.vue`, `Connector.vue`, `SheetContent.vue`, `global.d.ts`?**
  _High betweenness centrality (0.197) - this node is a cross-community bridge._
- **Should `ParseVoiceCommand` be split into smaller, more focused modules?**
  _Cohesion score 0.06993006993006994 - nodes in this community are weakly interconnected._
- **Why does `onAppCommand()` connect `galaxy/Index.vue` to `GalaxyView.vue`, `Edit.vue`, `VoiceCommand.vue`, `notes/Index.vue`, `Note`?**
  _High betweenness centrality (0.145) - this node is a cross-community bridge._
- **Should `reka-ui` be split into smaller, more focused modules?**
  _Cohesion score 0.04295220810647308 - nodes in this community are weakly interconnected._