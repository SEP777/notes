# Graph Report - notes  (2026-12-02)

## Corpus Check
- 449 files · ~119,131 words
- Verdict: corpus is large enough that graph structure adds value.
- Unclassified: 31 file(s) not represented in the graph (top: (none) 17, .service 4, .conf 2)

## Summary
- 2941 nodes · 6006 edges · 178 communities (120 shown, 58 thin omitted)
- Extraction: 96% EXTRACTED · 4% INFERRED · 0% AMBIGUOUS · INFERRED: 230 edges (avg confidence: 0.87)
- Token cost: 0 input · 0 output

## Graph Freshness
- Built from commit: `7aff430f`
- Run `git rev-parse HEAD` and compare to check if the graph is stale.
- Run `graphify update .` after code changes (no API cost).

## Community Hubs (Navigation)
- Folder
- ParseVoiceCommand
- Board
- reka-ui
- Illuminate\Foundation\Http\FormRequest
- button/index.ts
- dialog/index.ts
- @vueuse/core
- GalaxyView.vue
- Edit.vue
- Illuminate\Contracts\JsonSchema\JsonSchema
- EditorToolbar.vue
- VoiceCommand.vue
- useAppearance.ts
- app.ts
- boards/Show.vue
- @inertiajs/vue3
- FolderDialog.vue
- SelectContent.vue
- VoiceWriteTest.php
- FolderTree.vue
- Illuminate\Http\Request
- NoteHtml
- vue
- types/index.ts
- Sidebar.vue
- boardRouting.ts
- notes/Index.vue
- BoardTest.php
- TwoFactorRecoveryCodes.vue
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
- NotesKnowledge.php
- @inertiajs/vue3
- Illuminate\Database\Eloquent\Factories\Factory
- SidebarProvider.vue
- AppServiceProvider.php
- RegistrationTest.php
- AppSidebar.vue
- performStep
- GalaxyScene
- devDependencies
- now
- TestCase
- ParagraphReorder.vue
- App\Mcp\Tools\ShowInApp
- System.vue
- dragMove.ts
- Note
- App\Models\Folder
- Appearance.vue
- PasskeyRegister.vue
- aliases
- BoardController.php
- Illuminate\Database\Schema\Blueprint
- @lucide/vue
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
- TransferTest.php
- save
- UserInfo.vue
- Pinwände
- composer.json
- require-dev
- updates
- Inertia\Response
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
- galaxyLayout.ts
- 0001_01_01_000000_create_users_table.php
- Administration
- config
- scripts
- linkPreview.ts
- QuickNote.vue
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
- GalaxyController.php
- FolderTemplateTest.php
- pnpm-workspace.yaml
- PasswordResetTest.php
- PasskeyRegister.vue
- computeRoutes
- Import & Export
- Verschieben und Ordnen
- Suchen
- SecurityTest.php
- Database\Factories\UserFactory
- useCurrentUrl.ts
- noteEditor.ts
- AlertError.vue
- Inertia\Response
- 2026_12_08_000001_add_galaxy_board.php
- cleanTitle
- App\Http\Controllers\Transfer\TransferController
- 0001_01_01_000002_create_jobs_table.php
- SheetContent.vue
- 2026_12_04_000003_create_oauth_refresh_tokens_table.php
- 2026_12_10_000001_add_claude_folder_to_users.php
- 2026_12_11_000001_add_markdown_to_notes.php
- Button.vue

## God Nodes (most connected - your core abstractions)
1. `vue` - 143 edges
2. `User` - 110 edges
3. `cn()` - 94 edges
4. `reka-ui` - 78 edges
5. `Note` - 72 edges
6. `@inertiajs/vue3` - 60 edges
7. `@lucide/vue` - 56 edges
8. `Regeln` - 49 edges
9. `Folder` - 48 edges
10. `@vueuse/core` - 46 edges

## Surprising Connections (you probably didn't know these)
- `Komfort` --references--> `NoteHtml`  [INFERRED]
  ROADMAP.md → app/Support/NoteHtml.php
- `Regeln` --references--> `NotesFormat`  [INFERRED]
  CLAUDE.md → app/Actions/Transfer/NotesFormat.php
- `Regeln` --references--> `GalaxyController`  [INFERRED]
  CLAUDE.md → app/Http/Controllers/GalaxyController.php
- `Regeln` --references--> `NotesKnowledge`  [INFERRED]
  CLAUDE.md → app/Mcp/NotesKnowledge.php
- `Regeln` --references--> `SaveFolder`  [INFERRED]
  CLAUDE.md → app/Actions/Folders/SaveFolder.php

## Import Cycles
- 2-file cycle: `resources/js/components/ui/badge/Badge.vue -> resources/js/components/ui/badge/index.ts -> resources/js/components/ui/badge/Badge.vue`
- 2-file cycle: `resources/js/components/ui/alert/Alert.vue -> resources/js/components/ui/alert/index.ts -> resources/js/components/ui/alert/Alert.vue`
- 2-file cycle: `resources/js/components/ui/button/Button.vue -> resources/js/components/ui/button/index.ts -> resources/js/components/ui/button/Button.vue`
- 3-file cycle: `resources/js/components/ui/sidebar/SidebarMenuButton.vue -> resources/js/components/ui/sidebar/SidebarMenuButtonChild.vue -> resources/js/components/ui/sidebar/index.ts -> resources/js/components/ui/sidebar/SidebarMenuButton.vue`

## Communities (178 total, 58 thin omitted)

### Community 0 - "Folder"
Cohesion: 0.08
Nodes (12): {closure#1}(), DeleteFolder, SaveFolder, {closure#1}(), WrapInNewFolder, {closure#4}(), {closure#8}(), {closure#2}() (+4 more)

### Community 2 - "Board"
Cohesion: 0.21
Nodes (6): {closure#5}(), {closure#1}(), BoardController, {closure#1}(), {closure#1}(), Board

### Community 3 - "reka-ui"
Cohesion: 0.04
Nodes (41): reka-ui, emits, forwarded, props, props, props, emits, forwarded (+33 more)

### Community 4 - "Illuminate\Foundation\Http\FormRequest"
Cohesion: 0.05
Nodes (12): CreateNewUser, ResetUserPassword, PasswordValidationRules, ProfileValidationRules, BoardRequest, FolderRequest, NoteRequest, WrapFolderRequest (+4 more)

### Community 5 - "button/index.ts"
Cohesion: 0.09
Nodes (12): formAction, open, props, Props, props, { verify, isLoading, error, isSupported }, inputRef, props (+4 more)

### Community 6 - "dialog/index.ts"
Cohesion: 0.07
Nodes (19): emits, forwarded, props, props, delegatedProps, emits, forwarded, props (+11 more)

### Community 8 - "@vueuse/core"
Cohesion: 0.05
Nodes (35): class-variance-authority, @vueuse/core, delegatedProps, props, badgeVariants, BadgeVariants, delegatedProps, props (+27 more)

### Community 9 - "GalaxyView.vue"
Cohesion: 0.04
Nodes (47): autoRotate, bornAfter(), card, choose(), collapsed, container, dayLabel(), expandTo() (+39 more)

### Community 10 - "Edit.vue"
Cohesion: 0.06
Nodes (25): boardHref, body, confirmDelete, deleting, exportFormats, folder, folderColor, folderHref (+17 more)

### Community 11 - "Illuminate\Contracts\JsonSchema\JsonSchema"
Cohesion: 0.12
Nodes (10): ClaudeContext, CreateFolder, CreateNote, DeleteFolder, DeleteNote, GetNote, ListBoards, ListNotes (+2 more)

### Community 12 - "EditorToolbar.vue"
Cohesion: 0.07
Nodes (29): checklist, copySelection(), cursorPlaced, dictating, emit, formatButtons, formatOpen, insertDictated() (+21 more)

### Community 13 - "VoiceCommand.vue"
Cohesion: 0.07
Nodes (31): busy, canListen, Choice, choices, close(), expanded, flash, focusInput() (+23 more)

### Community 14 - "useAppearance.ts"
Cohesion: 0.21
Nodes (14): { appearance, updateAppearance }, tabs, appearance, getStoredAppearance(), handleSystemThemeChange(), initializeTheme(), LIGHT_ONLY_THEMES, mediaQuery() (+6 more)

### Community 15 - "app.ts"
Cohesion: 0.18
Nodes (9): @fontsource/instrument-sans@^5.3.0, @fontsource-variable/bricolage-grotesque@^5.3.0, @fontsource/instrument-sans, @fontsource-variable/bricolage-grotesque, { title = '', description = '' }, initializeFlashToast(), Appearance, FlashToast (+1 more)

### Community 16 - "boards/Show.vue"
Cohesion: 0.07
Nodes (30): backHref, BoardLink, bringToFront(), byId, Card, cards, clampScale(), confirmDelete (+22 more)

### Community 17 - "@inertiajs/vue3"
Cohesion: 0.12
Nodes (13): @inertiajs/vue3, Props, Chapter, props, query, results, snippet(), terms (+5 more)

### Community 18 - "FolderDialog.vue"
Cohesion: 0.08
Nodes (24): emit, open, passwordInput, color, customColor, formAction, open, props (+16 more)

### Community 19 - "SelectContent.vue"
Cohesion: 0.06
Nodes (19): emits, forwarded, props, delegatedProps, emits, forwarded, props, props (+11 more)

### Community 20 - "VoiceWriteTest.php"
Cohesion: 0.32
Nodes (15): {closure#1}(), {closure#10}(), {closure#11}(), {closure#12}(), {closure#13}(), {closure#2}(), {closure#3}(), {closure#4}() (+7 more)

### Community 21 - "FolderTree.vue"
Cohesion: 0.12
Nodes (11): props, style, blockers(), expanded, page, props, descendantIds(), folderDropBlockers() (+3 more)

### Community 22 - "Illuminate\Http\Request"
Cohesion: 0.08
Nodes (17): BoardList, NoteController, PaletteController, RemoteController, IntendedRedirect, {closure#1}(), {closure#10}(), {closure#2}() (+9 more)

### Community 23 - "NoteHtml"
Cohesion: 0.10
Nodes (15): {closure#1}(), {closure#1}(), NoteHtml, {closure#2}(), {closure#1}(), {closure#3}(), {closure#6}(), {closure#1}() (+7 more)

### Community 24 - "vue"
Cohesion: 0.04
Nodes (54): vue, props, props, props, props, props, props, props (+46 more)

### Community 25 - "types/index.ts"
Cohesion: 0.08
Nodes (12): className, Props, props, Props, Props, Props, { breadcrumbs = [] }, startRemotePolling() (+4 more)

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
Cohesion: 0.14
Nodes (5): Props, isRecoveryCodesVisible, recoveryCodeSectionRef, { recoveryCodesList, fetchRecoveryCodes, errors }, page

### Community 33 - "dependencies"
Cohesion: 0.11
Nodes (19): dependencies, class-variance-authority@^0.7.1, clsx@^2.1.1, @inertiajs/vue3@^3.0.0, @lucide/vue@^1.17.0, reka-ui@^2.9.8, tailwind-merge@^3.2.0, tailwindcss@^4.1.1 (+11 more)

### Community 34 - "NoteList.vue"
Cohesion: 0.29
Nodes (7): formatListDate(), formatLongDate(), long, short, startOfDay(), time, weekday

### Community 36 - "User"
Cohesion: 0.10
Nodes (6): RemoteControl, {closure#1}(), {closure#2}(), User, BoardPolicy, FolderPolicy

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

### Community 45 - "ServerTasks"
Cohesion: 0.11
Nodes (10): SystemController, ServerTasks, Galaxie, Grundlagen, Komfort, Roadmap, Später, Verknüpfen (+2 more)

### Community 46 - "bootstrap/app.php"
Cohesion: 0.09
Nodes (8): EnsureAdmin, HandleAppearance, {closure#2}(), HandleInertiaRequests, {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}()

### Community 47 - "NotesKnowledge.php"
Cohesion: 0.12
Nodes (4): {closure#2}(), UpdateFolder, UpdateNote, WriteTool

### Community 48 - "@inertiajs/vue3"
Cohesion: 0.06
Nodes (22): { hasSetupData, clearTwoFactorAuthData }, showSetupModal, code, { copy, copied }, isOpen, modalConfig, pinInputContainerRef, Props (+14 more)

### Community 49 - "Illuminate\Database\Eloquent\Factories\Factory"
Cohesion: 0.19
Nodes (3): BoardFactory, FolderFactory, NoteFactory

### Community 50 - "SidebarProvider.vue"
Cohesion: 0.16
Nodes (14): emits, isMobile, open, openMobile, props, setOpen(), state, toggleSidebar() (+6 more)

### Community 51 - "AppServiceProvider.php"
Cohesion: 0.14
Nodes (4): AppServiceProvider, {closure#1}(), {closure#2}(), FortifyServiceProvider

### Community 53 - "AppSidebar.vue"
Cohesion: 0.08
Nodes (15): activeId, activePath, isAdmin, { isCurrentUrl, isCurrentOrParentUrl }, openPalette(), page, { setOpenMobile }, showFolderDialog (+7 more)

### Community 54 - "performStep"
Cohesion: 0.20
Nodes (19): cancel(), choose(), collapse(), confirmPending(), done(), failed(), listenForAnswer(), performStep() (+11 more)

### Community 56 - "devDependencies"
Cohesion: 0.09
Nodes (25): @inertiajs/vite@^3.0.0, laravel-vite-plugin@^3.0.0, devDependencies, concurrently@^10.0.3, @laravel/vite-plugin-wayfinder@^0.1.3, @tailwindcss/vite@^4.1.11, @types/node@^22.13.5, @types/three@0.187.0 (+17 more)

### Community 57 - "now"
Cohesion: 0.17
Nodes (4): {closure#1}(), {closure#2}(), EmailVerificationTest, {closure#1}()

### Community 58 - "TestCase"
Cohesion: 0.14
Nodes (5): {closure#1}(), PasswordConfirmationTest, ExampleTest, ProfileUpdateTest, TestCase

### Community 59 - "ParagraphReorder.vue"
Cohesion: 0.13
Nodes (17): @tiptap/core@3.33.1, @tiptap/core, autoScroll(), changed, draggingKey, emit, { groups, gaps }, Item (+9 more)

### Community 61 - "System.vue"
Cohesion: 0.12
Nodes (8): busy, data, Payload, percent, props, savingRegistration, stateLabel, UpdateStatus

### Community 62 - "dragMove.ts"
Cohesion: 0.21
Nodes (14): onKey(), attach(), cancelPress(), autoScroll(), begin(), DragElement, DragSource, findTarget() (+6 more)

### Community 63 - "Note"
Cohesion: 0.07
Nodes (12): {closure#2}(), {closure#1}(), {closure#4}(), {closure#4}(), {closure#1}(), {closure#2}(), {closure#2}(), Note (+4 more)

### Community 64 - "App\Models\Folder"
Cohesion: 0.10
Nodes (9): {closure#10}(), {closure#5}(), {closure#8}(), {closure#9}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#1}() (+1 more)

### Community 65 - "Appearance.vue"
Cohesion: 0.21
Nodes (9): applyTheme(), initializeThemes(), isLightOnly(), ThemeId, THEMES, choose(), current, page (+1 more)

### Community 66 - "PasskeyRegister.vue"
Cohesion: 0.13
Nodes (8): Props, Props, Props, props, Auth, Passkey, TwoFactorConfigContent, User

### Community 67 - "aliases"
Cohesion: 0.12
Nodes (15): aliases, components, composables, lib, ui, utils, iconLibrary, $schema (+7 more)

### Community 68 - "BoardController.php"
Cohesion: 0.09
Nodes (15): {closure#3}(), {closure#4}(), {closure#6}(), {closure#7}(), {closure#8}(), {closure#9}(), {closure#1}(), {closure#2}() (+7 more)

### Community 69 - "Illuminate\Database\Schema\Blueprint"
Cohesion: 0.15
Nodes (9): {closure#1}(), {closure#2}(), {closure#1}(), {closure#3}(), {closure#5}(), {closure#6}(), {closure#1}(), {closure#2}() (+1 more)

### Community 70 - "@lucide/vue"
Cohesion: 0.07
Nodes (21): @lucide/vue, delegatedProps, emits, forwarded, props, delegatedProps, emits, forwarded (+13 more)

### Community 72 - "AvatarFallback.vue"
Cohesion: 0.25
Nodes (4): props, delegatedProps, props, props

### Community 73 - "CommandPalette.vue"
Cohesion: 0.09
Nodes (16): active, choose(), commands, found, go(), Item, items, onKey() (+8 more)

### Community 74 - "NotesServerTest.php"
Cohesion: 0.12
Nodes (8): GetBoard, audiNotes(), {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), {closure#6}()

### Community 75 - "Sprachbefehle"
Cohesion: 0.17
Nodes (11): Anlegen, schreiben und ändern, Auch über Claude, Datenschutz, Diktieren in einer Notiz, Gut zu wissen, Mehrere Befehle in einem Satz, Nur in der Galaxie, So geht's (+3 more)

### Community 76 - "TooltipContent.vue"
Cohesion: 0.10
Nodes (12): delegatedProps, { isMobile, state }, props, emits, forwarded, props, delegatedProps, emits (+4 more)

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
Cohesion: 0.14
Nodes (13): LinkNotes, {closure#10}(), {closure#11}(), {closure#13}(), {closure#14}(), {closure#3}(), {closure#4}(), {closure#6}() (+5 more)

### Community 82 - "save"
Cohesion: 0.19
Nodes (13): vue-sonner@^2.0.0, vue-sonner, dirty(), makeTemplate(), moveTo(), onBeforeUnload(), onHidden(), save() (+5 more)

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
Cohesion: 0.12
Nodes (4): Controller, ProfileController, SecurityController, ThemeController

### Community 89 - "LinkPreview"
Cohesion: 0.16
Nodes (7): {closure#1}(), LinkPreview, {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), previewWith()

### Community 90 - "button/index.ts"
Cohesion: 0.08
Nodes (11): Props, { isCurrentOrParentUrl }, sidebarNavItems, App, busy, copied, disconnecting, props (+3 more)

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
Cohesion: 0.17
Nodes (9): NotesServer, {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), {closure#6}(), {closure#7}() (+1 more)

### Community 102 - "galaxyScene.ts"
Cohesion: 0.13
Nodes (12): ageGlow(), CORE_HOLE, G_NOTES, GalaxyLayout, seeded(), BOARD_STRING, DiscStar, GALAXY_STRING (+4 more)

### Community 103 - "galaxyLayout.ts"
Cohesion: 0.16
Nodes (16): advance(), buildLayout(), cloudRadius(), FolderNode, GalaxyFolder, GalaxyNote, kepler(), NoteNode (+8 more)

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
Cohesion: 0.15
Nodes (12): fetchLinkPreview(), firstUrl(), LinkPreview, loneUrl(), editorText(), addLinkPreview(), chooseLink(), editor (+4 more)

### Community 109 - "QuickNote.vue"
Cohesion: 0.29
Nodes (4): creating, HIDDEN_ON, page, visible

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
Cohesion: 0.13
Nodes (13): @inertiajs/core, InertiaConfig, vite/client, ImportMeta, ImportMetaEnv, vue, ComponentCustomProperties, GlobalDirectives (+5 more)

### Community 128 - "GalaxyController.php"
Cohesion: 0.09
Nodes (4): {closure#1}(), {closure#3}(), GalaxyController, NoteMarkdown

### Community 134 - "PasskeyRegister.vue"
Cohesion: 0.22
Nodes (6): @laravel/passkeys@^0.2.0, @laravel/passkeys, emit, name, { register, isLoading, error, isSupported }, showForm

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

### Community 159 - "SecurityTest.php"
Cohesion: 0.21
Nodes (4): {closure#1}(), {closure#1}(), {closure#2}(), SecurityTest

### Community 161 - "useCurrentUrl.ts"
Cohesion: 0.33
Nodes (8): currentUrlReactive, page, useCurrentUrl(), isCurrentOrParentUrl(), isCurrentUrl(), whenCurrentUrl(), UseCurrentUrlReturn, toUrl()

### Community 162 - "noteEditor.ts"
Cohesion: 0.13
Nodes (18): @tiptap/extensions@3.33.1, @tiptap/pm@3.33.1, @tiptap/starter-kit@3.33.1, @tiptap/extensions, @tiptap/pm, @tiptap/starter-kit, Checklist, isBlankNode() (+10 more)

### Community 163 - "AlertError.vue"
Cohesion: 0.20
Nodes (6): Props, props, uniqueErrors, props, alertVariants, AlertVariants

### Community 165 - "Inertia\Response"
Cohesion: 0.10
Nodes (6): LoadHandbook, HelpController, LinkPreviewController, ShareController, {closure#1}(), ConnectorController

### Community 166 - "2026_12_08_000001_add_galaxy_board.php"
Cohesion: 0.40
Nodes (3): {closure#1}(), {closure#2}(), up()

### Community 169 - "cleanTitle"
Cohesion: 0.29
Nodes (7): cleanTitle(), firstLine(), extensions, headTitle, isBlank, tidyTitle(), titlePlaceholder

### Community 170 - "App\Http\Controllers\Transfer\TransferController"
Cohesion: 0.16
Nodes (4): ExportNotes, {closure#2}(), ImportNotes, TransferController

### Community 171 - "0001_01_01_000002_create_jobs_table.php"
Cohesion: 0.33
Nodes (3): {closure#1}(), {closure#2}(), {closure#3}()

### Community 172 - "SheetContent.vue"
Cohesion: 0.22
Nodes (7): delegatedProps, emits, forwarded, props, SheetContentProps, delegatedProps, props

### Community 177 - "Button.vue"
Cohesion: 0.50
Nodes (4): Props, props, buttonVariants, ButtonVariants

## Knowledge Gaps
- **58 thin communities (<3 nodes) omitted from report** — run `graphify query` to explore isolated nodes.

## Suggested Questions
_Questions this graph is uniquely positioned to answer:_

- **Why does `Regeln` connect `Regeln` to `Folder`, `ParseVoiceCommand`, `GalaxyController.php`, `Board`, `Illuminate\Http\Request`, `NoteHtml`, `NotesKnowledge`, `noteEditor.ts`, `User`, `Inertia\Response`, `ClaudeFolderTest.php`, `App\Http\Controllers\Transfer\TransferController`, `ServerTasks`, `NotesKnowledge.php`, `performStep`, `GalaxyScene`, `ParagraphReorder.vue`, `Note`, `PerformVoiceAction`, `CommandPalette.vue`, `TransferTest.php`, `WriteToolsTest.php`, `galaxyScene.ts`, `galaxyLayout.ts`?**
  _High betweenness centrality (0.409) - this node is a cross-community bridge._
- **Are the 2 inferred relationships involving `Note` (e.g. with `.store()` and `.createClaudeFolder()`) actually correct?**
  _`Note` has 2 INFERRED edges - model-reasoned connections that need verification._
- **Should `Folder` be split into smaller, more focused modules?**
  _Cohesion score 0.0792156862745098 - nodes in this community are weakly interconnected._
- **Why does `vue` connect `vue` to `reka-ui`, `button/index.ts`, `PasskeyRegister.vue`, `dialog/index.ts`, `@vueuse/core`, `GalaxyView.vue`, `Edit.vue`, `EditorToolbar.vue`, `VoiceCommand.vue`, `useAppearance.ts`, `boards/Show.vue`, `@inertiajs/vue3`, `FolderDialog.vue`, `SelectContent.vue`, `FolderTree.vue`, `types/index.ts`, `Sidebar.vue`, `notes/Index.vue`, `TwoFactorRecoveryCodes.vue`, `dependencies`, `useCurrentUrl.ts`, `AlertError.vue`, `package.json`, `InputOTPSlot.vue`, `transfer/Index.vue`, `SheetContent.vue`, `@inertiajs/vue3`, `Button.vue`, `SidebarProvider.vue`, `AppSidebar.vue`, `ParagraphReorder.vue`, `System.vue`, `dragMove.ts`, `Appearance.vue`, `@lucide/vue`, `AvatarFallback.vue`, `CommandPalette.vue`, `TooltipContent.vue`, `UserInfo.vue`, `button/index.ts`, `galaxyLayout.ts`, `QuickNote.vue`, `global.d.ts`?**
  _High betweenness centrality (0.194) - this node is a cross-community bridge._
- **Should `reka-ui` be split into smaller, more focused modules?**
  _Cohesion score 0.04295220810647308 - nodes in this community are weakly interconnected._
- **Why does `onAppCommand()` connect `galaxyLayout.ts` to `CommandPalette.vue`, `GalaxyView.vue`, `Edit.vue`, `Regeln`, `notes/Index.vue`?**
  _High betweenness centrality (0.143) - this node is a cross-community bridge._
- **Should `Illuminate\Foundation\Http\FormRequest` be split into smaller, more focused modules?**
  _Cohesion score 0.0531986531986532 - nodes in this community are weakly interconnected._