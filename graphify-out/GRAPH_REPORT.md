# Graph Report - notes  (2026-12-02)

## Corpus Check
- 449 files · ~121,349 words
- Verdict: corpus is large enough that graph structure adds value.
- Unclassified: 31 file(s) not represented in the graph (top: (none) 17, .service 4, .conf 2)

## Summary
- 2957 nodes · 6023 edges · 186 communities (124 shown, 62 thin omitted)
- Extraction: 96% EXTRACTED · 4% INFERRED · 0% AMBIGUOUS · INFERRED: 229 edges (avg confidence: 0.87)
- Token cost: 0 input · 0 output

## Graph Freshness
- Built from commit: `54ff2721`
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
- HelpTest.php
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
- NoteHtml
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
- bootstrap/app.php
- bootstrap/app.php
- @inertiajs/vue3
- Database\Factories\UserFactory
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
- App\Models\Folder
- Appearance.vue
- @inertiajs/vue3
- aliases
- BoardController.php
- Illuminate\Database\Schema\Blueprint
- @lucide/vue
- PerformVoiceAction
- AvatarFallback.vue
- SidebarMenuSkeleton.vue
- NotesServerTest.php
- Sprachbefehle
- TooltipContent.vue
- Notizen schreiben
- Claude verbinden
- scripts
- AuthenticationTest
- TransferTest.php
- Welcome.vue
- UserInfo.vue
- Pinwände
- composer.json
- require-dev
- updates
- Controller
- LinkPreview
- button/index.ts
- Erste Schritte
- ConnectorTest.php
- ParseVoiceCommand.php
- require
- Galaxie
- Konto und Sicherheit
- Ordner
- Illuminate\Database\Migrations\Migration
- gridPath
- 2026_12_09_000001_add_template_to_folders.php
- WriteToolsTest.php
- galaxyScene.ts
- Profile.vue
- 0001_01_01_000000_create_users_table.php
- Administration
- config
- scripts
- linkPreview.ts
- .handle
- MarkdownNoteTest.php
- 2026_12_06_000001_add_claude_permissions_and_remote_commands.php
- install-server.sh
- psr-4
- laravel
- 0001_01_01_000001_create_cache_table.php
- Regeln
- sendJson
- 2026_11_27_000001_add_is_admin_to_users_table.php
- 2026_11_30_000001_create_folders_and_notes_tables.php
- 2026_12_01_000001_add_custom_title_to_notes_table.php
- Illuminate\Support\Facades\Schema
- 2026_12_04_000002_create_oauth_access_tokens_table.php
- 2026_12_04_000004_create_oauth_clients_table.php
- global.d.ts
- 2026_12_05_000001_add_theme_to_users_table.php
- DatabaseSeeder.php
- Security.vue
- NotesServer.php
- pnpm-workspace.yaml
- FolderTree.vue
- Illuminate\Database\Eloquent\Relations\BelongsTo
- Import & Export
- Verschieben und Ordnen
- Suchen
- SecurityTest
- save
- noteEditor.ts
- Badge.vue
- Inertia\Response
- 2026_12_08_000001_add_galaxy_board.php
- clsx
- NavMain.vue
- App\Http\Controllers\Transfer\TransferController
- 0001_01_01_000002_create_jobs_table.php
- PasskeyRegister.vue
- 2026_12_04_000003_create_oauth_refresh_tokens_table.php
- 2026_12_10_000001_add_claude_folder_to_users.php
- 2026_12_11_000001_add_markdown_to_notes.php
- useCurrentUrl.ts
- Roadmap
- ProfileUpdateTest
- NavUser.vue
- DialogContent.vue
- BoardRequest
- Button.vue
- Dialog.vue
- computeRoutes

## God Nodes (most connected - your core abstractions)
1. `vue` - 144 edges
2. `User` - 110 edges
3. `cn()` - 94 edges
4. `reka-ui` - 78 edges
5. `Note` - 72 edges
6. `@inertiajs/vue3` - 60 edges
7. `@lucide/vue` - 57 edges
8. `Regeln` - 48 edges
9. `Folder` - 48 edges
10. `@vueuse/core` - 46 edges

## Surprising Connections (you probably didn't know these)
- `Komfort` --references--> `NoteHtml`  [INFERRED]
  ROADMAP.md → app/Support/NoteHtml.php
- `Später` --references--> `ServerTasks`  [INFERRED]
  ROADMAP.md → app/System/ServerTasks.php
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

## Communities (186 total, 62 thin omitted)

### Community 0 - "Folder"
Cohesion: 0.14
Nodes (10): {closure#1}(), DeleteFolder, SaveFolder, {closure#1}(), WrapInNewFolder, {closure#2}(), {closure#3}(), FolderController (+2 more)

### Community 2 - "Board"
Cohesion: 0.21
Nodes (6): {closure#5}(), {closure#1}(), BoardController, {closure#1}(), {closure#1}(), Board

### Community 3 - "reka-ui"
Cohesion: 0.04
Nodes (41): reka-ui, emits, forwarded, props, props, props, emits, forwarded (+33 more)

### Community 4 - "Illuminate\Foundation\Http\FormRequest"
Cohesion: 0.07
Nodes (9): PasswordValidationRules, ProfileValidationRules, FolderRequest, NoteRequest, WrapFolderRequest, PasswordUpdateRequest, ProfileDeleteRequest, ProfileUpdateRequest (+1 more)

### Community 5 - "button/index.ts"
Cohesion: 0.08
Nodes (13): Props, props, { verify, isLoading, error, isSupported }, inputRef, props, showPassword, Props, inputEmail (+5 more)

### Community 6 - "lib/utils.ts"
Cohesion: 0.06
Nodes (31): props, props, props, props, props, props, props, props (+23 more)

### Community 8 - "@vueuse/core"
Cohesion: 0.06
Nodes (30): @vueuse/core, delegatedProps, props, navigationMenuTriggerStyle, delegatedProps, emits, forwarded, props (+22 more)

### Community 9 - "GalaxyView.vue"
Cohesion: 0.04
Nodes (47): autoRotate, bornAfter(), card, choose(), collapsed, container, dayLabel(), expandTo() (+39 more)

### Community 10 - "Edit.vue"
Cohesion: 0.05
Nodes (34): editorText(), cleanTitle(), firstLine(), boardHref, body, confirmDelete, deleting, exportFormats (+26 more)

### Community 11 - "Illuminate\Contracts\JsonSchema\JsonSchema"
Cohesion: 0.10
Nodes (13): {closure#2}(), CreateFolder, CreateNote, DeleteFolder, DeleteNote, GetNote, ListBoards, ListNotes (+5 more)

### Community 12 - "EditorToolbar.vue"
Cohesion: 0.07
Nodes (29): checklist, copySelection(), cursorPlaced, dictating, emit, formatButtons, formatOpen, insertDictated() (+21 more)

### Community 13 - "VoiceCommand.vue"
Cohesion: 0.07
Nodes (50): busy, cancel(), canListen, Choice, choices, choose(), close(), collapse() (+42 more)

### Community 14 - "useAppearance.ts"
Cohesion: 0.21
Nodes (14): { appearance, updateAppearance }, tabs, appearance, getStoredAppearance(), handleSystemThemeChange(), initializeTheme(), LIGHT_ONLY_THEMES, mediaQuery() (+6 more)

### Community 15 - "app.ts"
Cohesion: 0.28
Nodes (5): { title = '', description = '' }, initializeFlashToast(), Appearance, FlashToast, ResolvedAppearance

### Community 16 - "boards/Show.vue"
Cohesion: 0.07
Nodes (30): backHref, BoardLink, bringToFront(), byId, Card, cards, clampScale(), confirmDelete (+22 more)

### Community 17 - "SystemTest.php"
Cohesion: 0.09
Nodes (6): CreateNewUser, {closure#2}(), {closure#5}(), GET /(), {closure#12}(), {closure#14}()

### Community 18 - "FolderDialog.vue"
Cohesion: 0.08
Nodes (25): formAction, open, props, emit, open, passwordInput, color, customColor (+17 more)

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
Cohesion: 0.07
Nodes (21): active, choose(), commands, found, go(), Item, items, onKey() (+13 more)

### Community 23 - "NoteHtml"
Cohesion: 0.11
Nodes (15): {closure#1}(), {closure#1}(), NoteHtml, {closure#2}(), {closure#1}(), {closure#3}(), {closure#6}(), {closure#1}() (+7 more)

### Community 24 - "vue"
Cohesion: 0.05
Nodes (29): vue, sidebarMenuButtonVariants, SidebarMenuButtonVariants, props, props, props, props, props (+21 more)

### Community 25 - "AppSidebarLayout.vue"
Cohesion: 0.13
Nodes (8): className, Props, props, Props, Props, startRemotePolling(), poll(), AppVariant

### Community 26 - "Sidebar.vue"
Cohesion: 0.06
Nodes (22): emits, forwarded, props, props, delegatedProps, emits, forwarded, props (+14 more)

### Community 27 - "boardRouting.ts"
Cohesion: 0.13
Nodes (25): anchor(), Bezier, bezierAt(), catmullRom(), center(), densify(), hits(), inflate() (+17 more)

### Community 28 - "notes/Index.vue"
Cohesion: 0.07
Nodes (18): backDropKey, backHref, backLabel, boardDialog, confirmDelete, creating, deleting, folderDialog (+10 more)

### Community 30 - "@inertiajs/vue3"
Cohesion: 0.09
Nodes (12): { hasSetupData, clearTwoFactorAuthData }, showSetupModal, isRecoveryCodesVisible, recoveryCodeSectionRef, { recoveryCodesList, fetchRecoveryCodes, errors }, errors, hasSetupData, manualSetupKey (+4 more)

### Community 33 - "dependencies"
Cohesion: 0.07
Nodes (28): dependencies, class-variance-authority@^0.7.1, @fontsource/instrument-sans@^5.3.0, @fontsource-variable/bricolage-grotesque@^5.3.0, @inertiajs/vue3@^3.0.0, @laravel/passkeys@^0.2.0, @lucide/vue@^1.17.0, reka-ui@^2.9.8 (+20 more)

### Community 34 - "NoteList.vue"
Cohesion: 0.20
Nodes (9): formatListDate(), formatLongDate(), long, short, startOfDay(), time, weekday, vDragMove (+1 more)

### Community 36 - "User"
Cohesion: 0.09
Nodes (7): RemoteControl, {closure#1}(), {closure#2}(), User, BoardPolicy, FolderPolicy, NotePolicy

### Community 37 - "ClaudeFolderTest.php"
Cohesion: 0.26
Nodes (8): {closure#1}(), {closure#2}(), {closure#4}(), {closure#5}(), {closure#6}(), {closure#7}(), instructionsFor(), {closure#9}()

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
Cohesion: 0.11
Nodes (16): tree, props, style, choose(), emit, open, options, page (+8 more)

### Community 43 - "Notes auf den Server bringen"
Cohesion: 0.11
Nodes (16): 1. DNS, 2. Installationsskript auf den Server kopieren und starten, 3. Konto anlegen, Claude-Connector, Einmalig: Installation, Mikrofon für Sprachbefehle, Notes auf den Server bringen, PHP nach dem Update neu laden (einmalig nachziehen) (+8 more)

### Community 44 - "compilerOptions"
Cohesion: 0.10
Nodes (20): compilerOptions, allowJs, esModuleInterop, forceConsistentCasingInFileNames, isolatedModules, jsx, jsxImportSource, lib (+12 more)

### Community 45 - "ServerTasks"
Cohesion: 0.17
Nodes (3): SystemController, ServerTasks, {closure#1}()

### Community 46 - "bootstrap/app.php"
Cohesion: 0.07
Nodes (16): BoardList, GalaxyController, NoteController, PaletteController, RemoteController, {closure#2}(), HandleInertiaRequests, IntendedRedirect (+8 more)

### Community 47 - "bootstrap/app.php"
Cohesion: 0.10
Nodes (6): EnsureAdmin, HandleAppearance, {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}()

### Community 48 - "@inertiajs/vue3"
Cohesion: 0.09
Nodes (13): code, { copy, copied }, isOpen, modalConfig, pinInputContainerRef, Props, props, { qrCodeSvg, manualSetupKey, clearSetupData, fetchSetupData, errors } (+5 more)

### Community 49 - "Database\Factories\UserFactory"
Cohesion: 0.06
Nodes (5): BoardFactory, FolderFactory, NoteFactory, {closure#2}(), UserFactory

### Community 50 - "SidebarProvider.vue"
Cohesion: 0.16
Nodes (14): emits, isMobile, open, openMobile, props, setOpen(), state, toggleSidebar() (+6 more)

### Community 51 - "AppServiceProvider.php"
Cohesion: 0.12
Nodes (3): AppServiceProvider, {closure#1}(), FortifyServiceProvider

### Community 53 - "AppSidebar.vue"
Cohesion: 0.12
Nodes (11): activeId, activePath, isAdmin, { isCurrentUrl, isCurrentOrParentUrl }, openPalette(), page, { setOpenMobile }, showFolderDialog (+3 more)

### Community 54 - "Breadcrumbs.vue"
Cohesion: 0.17
Nodes (3): Props, { breadcrumbs = [] }, BreadcrumbItem

### Community 56 - "vite.config.ts"
Cohesion: 0.15
Nodes (12): @inertiajs/vite@^3.0.0, laravel-vite-plugin@^3.0.0, @laravel/vite-plugin-wayfinder@^0.1.3, @tailwindcss/vite@^4.1.11, vite-plus@1.4.0, @vitejs/plugin-vue@^6.0.0, @inertiajs/vite, laravel-vite-plugin (+4 more)

### Community 57 - "now"
Cohesion: 0.17
Nodes (4): {closure#1}(), {closure#2}(), EmailVerificationTest, {closure#1}()

### Community 58 - "TestCase"
Cohesion: 0.16
Nodes (8): {closure#1}(), PasswordConfirmationTest, {closure#1}(), TwoFactorChallengeTest, ExampleTest, {closure#1}(), {closure#2}(), TestCase

### Community 59 - "ParagraphReorder.vue"
Cohesion: 0.13
Nodes (17): @tiptap/core@3.33.1, @tiptap/core, autoScroll(), changed, draggingKey, emit, { groups, gaps }, Item (+9 more)

### Community 61 - "System.vue"
Cohesion: 0.12
Nodes (8): busy, data, Payload, percent, props, savingRegistration, stateLabel, UpdateStatus

### Community 62 - "dragMove.ts"
Cohesion: 0.21
Nodes (13): attach(), cancelPress(), autoScroll(), begin(), DragElement, DragSource, findTarget(), finish() (+5 more)

### Community 63 - "Note"
Cohesion: 0.08
Nodes (12): {closure#2}(), {closure#1}(), {closure#4}(), {closure#4}(), {closure#1}(), {closure#2}(), {closure#2}(), Note (+4 more)

### Community 64 - "App\Models\Folder"
Cohesion: 0.10
Nodes (9): {closure#10}(), {closure#5}(), {closure#8}(), {closure#9}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#1}() (+1 more)

### Community 65 - "Appearance.vue"
Cohesion: 0.21
Nodes (9): applyTheme(), initializeThemes(), isLightOnly(), ThemeId, THEMES, choose(), current, page (+1 more)

### Community 66 - "@inertiajs/vue3"
Cohesion: 0.21
Nodes (9): @inertiajs/vue3, Props, Chapter, props, query, results, snippet(), terms (+1 more)

### Community 67 - "aliases"
Cohesion: 0.12
Nodes (15): aliases, components, composables, lib, ui, utils, iconLibrary, $schema (+7 more)

### Community 68 - "BoardController.php"
Cohesion: 0.12
Nodes (15): {closure#3}(), {closure#4}(), {closure#6}(), {closure#7}(), {closure#8}(), {closure#9}(), {closure#1}(), {closure#2}() (+7 more)

### Community 69 - "Illuminate\Database\Schema\Blueprint"
Cohesion: 0.15
Nodes (9): {closure#1}(), {closure#2}(), {closure#1}(), {closure#3}(), {closure#5}(), {closure#6}(), {closure#1}(), {closure#2}() (+1 more)

### Community 70 - "@lucide/vue"
Cohesion: 0.07
Nodes (20): @lucide/vue, delegatedProps, emits, forwarded, props, delegatedProps, emits, forwarded (+12 more)

### Community 72 - "AvatarFallback.vue"
Cohesion: 0.25
Nodes (4): props, delegatedProps, props, props

### Community 73 - "SidebarMenuSkeleton.vue"
Cohesion: 0.25
Nodes (4): props, width, props, SkeletonProps

### Community 74 - "NotesServerTest.php"
Cohesion: 0.16
Nodes (8): GetBoard, audiNotes(), {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), {closure#6}()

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

### Community 81 - "TransferTest.php"
Cohesion: 0.19
Nodes (12): {closure#10}(), {closure#11}(), {closure#13}(), {closure#14}(), {closure#3}(), {closure#4}(), {closure#6}(), {closure#7}() (+4 more)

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
Nodes (4): Controller, ProfileController, SecurityController, ThemeController

### Community 89 - "LinkPreview"
Cohesion: 0.16
Nodes (7): {closure#1}(), LinkPreview, {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), previewWith()

### Community 90 - "button/index.ts"
Cohesion: 0.11
Nodes (8): { isCurrentOrParentUrl }, sidebarNavItems, App, busy, copied, disconnecting, props, savingRights

### Community 91 - "Erste Schritte"
Cohesion: 0.29
Nodes (6): Als App auf den Home-Bildschirm, Anmelden, Die erste Notiz, Die Seitenleiste, Die Startseite, Erste Schritte

### Community 92 - "ConnectorTest.php"
Cohesion: 0.19
Nodes (4): {closure#1}(), {closure#3}(), {closure#5}(), connectedClient()

### Community 93 - "ParseVoiceCommand.php"
Cohesion: 0.12
Nodes (5): {closure#1}(), {closure#2}(), {closure#5}(), {closure#6}(), {closure#7}()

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
Nodes (8): {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), {closure#6}(), {closure#7}(), writer()

### Community 102 - "galaxyScene.ts"
Cohesion: 0.09
Nodes (25): advance(), ageGlow(), buildLayout(), cloudRadius(), CORE_HOLE, FolderNode, G_NOTES, GalaxyFolder (+17 more)

### Community 103 - "Profile.vue"
Cohesion: 0.13
Nodes (4): Props, page, user, User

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

### Community 108 - "linkPreview.ts"
Cohesion: 0.18
Nodes (10): fetchLinkPreview(), firstUrl(), LinkPreview, loneUrl(), addLinkPreview(), chooseLink(), editor, loadLinkItems() (+2 more)

### Community 110 - "MarkdownNoteTest.php"
Cohesion: 0.19
Nodes (5): {closure#11}(), {closure#5}(), {closure#8}(), {closure#9}(), markdownNote()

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

### Community 117 - "Regeln"
Cohesion: 0.18
Nodes (8): NotesFormat, Themes, Arbeitsweise, Befehle, CLAUDE.md – Notes, graphify, Regeln, Stack

### Community 118 - "sendJson"
Cohesion: 0.22
Nodes (10): sendJson(), xsrfToken(), connect(), finishGesture(), onPointerDown(), onPointerUp(), openNote(), pinchStart() (+2 more)

### Community 125 - "global.d.ts"
Cohesion: 0.14
Nodes (13): @inertiajs/core, InertiaConfig, vite/client, ImportMeta, ImportMetaEnv, vue, ComponentCustomProperties, GlobalDirectives (+5 more)

### Community 128 - "Security.vue"
Cohesion: 0.15
Nodes (7): Props, Props, Props, props, Auth, Passkey, TwoFactorConfigContent

### Community 134 - "FolderTree.vue"
Cohesion: 0.17
Nodes (8): blockers(), expanded, page, props, descendantIds(), folderDropBlockers(), FolderNode, subfolderBlockers()

### Community 156 - "Import & Export"
Cohesion: 0.40
Nodes (4): Dateiformat, Exportieren, Import & Export, Importieren

### Community 157 - "Verschieben und Ordnen"
Cohesion: 0.40
Nodes (4): Drag & Drop, Verschieben-Dialog, Verschieben und Ordnen, Überordner erstellen

### Community 158 - "Suchen"
Cohesion: 0.50
Nodes (3): Befehlspalette (Strg + K), So funktioniert die Suche, Suchen

### Community 161 - "save"
Cohesion: 0.19
Nodes (13): vue-sonner@^2.0.0, vue-sonner, dirty(), makeTemplate(), moveTo(), onBeforeUnload(), onHidden(), save() (+5 more)

### Community 162 - "noteEditor.ts"
Cohesion: 0.19
Nodes (13): Checklist, isBlankNode(), joinParagraphs(), noteExtensions(), NoteLink, paragraphAround(), paragraphGroups(), ParagraphMarks (+5 more)

### Community 163 - "Badge.vue"
Cohesion: 0.10
Nodes (13): class-variance-authority, Props, props, uniqueErrors, props, props, props, alertVariants (+5 more)

### Community 165 - "Inertia\Response"
Cohesion: 0.11
Nodes (4): LinkPreviewController, ShareController, {closure#1}(), ConnectorController

### Community 166 - "2026_12_08_000001_add_galaxy_board.php"
Cohesion: 0.40
Nodes (3): {closure#1}(), {closure#2}(), up()

### Community 168 - "clsx"
Cohesion: 0.33
Nodes (4): clsx@^2.1.1, tailwindcss@^4.1.1, clsx, tailwindcss

### Community 169 - "NavMain.vue"
Cohesion: 0.25
Nodes (3): Props, { isCurrentUrl }, NavItem

### Community 170 - "App\Http\Controllers\Transfer\TransferController"
Cohesion: 0.08
Nodes (6): ResetUserPassword, {closure#4}(), {closure#8}(), {closure#2}(), ImportNotes, TransferController

### Community 171 - "0001_01_01_000002_create_jobs_table.php"
Cohesion: 0.33
Nodes (3): {closure#1}(), {closure#2}(), {closure#3}()

### Community 172 - "PasskeyRegister.vue"
Cohesion: 0.25
Nodes (5): @laravel/passkeys, emit, name, { register, isLoading, error, isSupported }, showForm

### Community 176 - "useCurrentUrl.ts"
Cohesion: 0.33
Nodes (8): currentUrlReactive, page, useCurrentUrl(), isCurrentOrParentUrl(), isCurrentUrl(), whenCurrentUrl(), UseCurrentUrlReturn, toUrl()

### Community 177 - "Roadmap"
Cohesion: 0.22
Nodes (8): Als Nächstes durchplanen, Galaxie, Grundlagen, Komfort, Roadmap, Später, Verknüpfen, Wissen schnell reinbekommen

### Community 179 - "NavUser.vue"
Cohesion: 0.25
Nodes (3): { isMobile, state }, page, user

### Community 180 - "DialogContent.vue"
Cohesion: 0.25
Nodes (6): delegatedProps, emits, forwarded, props, delegatedProps, props

### Community 183 - "Button.vue"
Cohesion: 0.50
Nodes (4): Props, props, buttonVariants, ButtonVariants

### Community 184 - "Dialog.vue"
Cohesion: 0.50
Nodes (3): emits, forwarded, props

### Community 185 - "computeRoutes"
Cohesion: 0.67
Nodes (3): computeRoutes(), rectOf(), scheduleRoutes()

## Knowledge Gaps
- **62 thin communities (<3 nodes) omitted from report** — run `graphify query` to explore isolated nodes.

## Suggested Questions
_Questions this graph is uniquely positioned to answer:_

- **Why does `Regeln` connect `Regeln` to `Folder`, `ParseVoiceCommand`, `NotesServer.php`, `Board`, `Illuminate\Contracts\JsonSchema\JsonSchema`, `VoiceCommand.vue`, `SystemTest.php`, `CommandPalette.vue`, `NoteHtml`, `NotesKnowledge`, `noteEditor.ts`, `User`, `Inertia\Response`, `ClaudeFolderTest.php`, `App\Http\Controllers\Transfer\TransferController`, `ServerTasks`, `bootstrap/app.php`, `GalaxyScene`, `Note`, `PerformVoiceAction`, `TransferTest.php`, `galaxyScene.ts`, `.handle`?**
  _High betweenness centrality (0.405) - this node is a cross-community bridge._
- **Are the 2 inferred relationships involving `Note` (e.g. with `.store()` and `.createClaudeFolder()`) actually correct?**
  _`Note` has 2 INFERRED edges - model-reasoned connections that need verification._
- **Should `Folder` be split into smaller, more focused modules?**
  _Cohesion score 0.14204545454545456 - nodes in this community are weakly interconnected._
- **Why does `vue` connect `vue` to `reka-ui`, `button/index.ts`, `FolderTree.vue`, `lib/utils.ts`, `@vueuse/core`, `GalaxyView.vue`, `Edit.vue`, `EditorToolbar.vue`, `VoiceCommand.vue`, `useAppearance.ts`, `boards/Show.vue`, `FolderDialog.vue`, `SelectContent.vue`, `CommandPalette.vue`, `AppSidebarLayout.vue`, `Sidebar.vue`, `notes/Index.vue`, `@inertiajs/vue3`, `dependencies`, `Badge.vue`, `package.json`, `InputOTPSlot.vue`, `transfer/Index.vue`, `PasskeyRegister.vue`, `@inertiajs/vue3`, `useCurrentUrl.ts`, `SidebarProvider.vue`, `NavUser.vue`, `DialogContent.vue`, `AppSidebar.vue`, `Button.vue`, `ParagraphReorder.vue`, `System.vue`, `dragMove.ts`, `Appearance.vue`, `@inertiajs/vue3`, `@lucide/vue`, `AvatarFallback.vue`, `SidebarMenuSkeleton.vue`, `TooltipContent.vue`, `Welcome.vue`, `UserInfo.vue`, `button/index.ts`, `Profile.vue`, `global.d.ts`?**
  _High betweenness centrality (0.205) - this node is a cross-community bridge._
- **Should `reka-ui` be split into smaller, more focused modules?**
  _Cohesion score 0.04295220810647308 - nodes in this community are weakly interconnected._
- **Why does `onAppCommand()` connect `CommandPalette.vue` to `GalaxyView.vue`, `Edit.vue`, `notes/Index.vue`, `Regeln`?**
  _High betweenness centrality (0.138) - this node is a cross-community bridge._
- **Should `Illuminate\Foundation\Http\FormRequest` be split into smaller, more focused modules?**
  _Cohesion score 0.06976744186046512 - nodes in this community are weakly interconnected._