# Graph Report - notes  (2026-12-02)

## Corpus Check
- 449 files · ~120,283 words
- Verdict: corpus is large enough that graph structure adds value.
- Unclassified: 31 file(s) not represented in the graph (top: (none) 17, .service 4, .conf 2)

## Summary
- 2945 nodes · 6011 edges · 178 communities (112 shown, 66 thin omitted)
- Extraction: 96% EXTRACTED · 4% INFERRED · 0% AMBIGUOUS · INFERRED: 229 edges (avg confidence: 0.87)
- Token cost: 0 input · 0 output

## Graph Freshness
- Built from commit: `e85cf94b`
- Run `git rev-parse HEAD` and compare to check if the graph is stale.
- Run `graphify update .` after code changes (no API cost).

## Community Hubs (Navigation)
- Folder
- ParseVoiceCommand
- Board
- reka-ui
- Illuminate\Foundation\Http\FormRequest
- button/index.ts
- @vueuse/core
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
- Illuminate\Http\JsonResponse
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
- NotesKnowledge.php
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
- CommandPalette.vue
- dragMove.ts
- Note
- App\Models\Folder
- Appearance.vue
- @lucide/vue
- aliases
- BoardController.php
- Illuminate\Database\Schema\Blueprint
- Checkbox.vue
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
- WriteTool
- UserInfo.vue
- Pinwände
- composer.json
- require-dev
- updates
- settings.php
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
- FolderRequest
- pnpm-workspace.yaml
- WrapFolderRequest
- .titleFrom
- Import & Export
- Verschieben und Ordnen
- Suchen
- SecurityTest.php
- @fontsource/instrument-sans
- noteEditor.ts
- Badge.vue
- Inertia\Response
- 2026_12_08_000001_add_galaxy_board.php
- tailwindcss@^4.1.1
- @tiptap/pm
- App\Http\Controllers\Transfer\TransferController
- 0001_01_01_000002_create_jobs_table.php
- SheetContent.vue
- 2026_12_04_000003_create_oauth_refresh_tokens_table.php
- 2026_12_10_000001_add_claude_folder_to_users.php
- 2026_12_11_000001_add_markdown_to_notes.php
- tw-animate-css@^1.2.5
- vue-input-otp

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
- `Regeln` --references--> `SaveFolder`  [INFERRED]
  CLAUDE.md → app/Actions/Folders/SaveFolder.php
- `Regeln` --references--> `ParseVoiceCommand`  [INFERRED]
  CLAUDE.md → app/Actions/Remote/ParseVoiceCommand.php
- `Regeln` --references--> `PerformVoiceAction`  [INFERRED]
  CLAUDE.md → app/Actions/Remote/PerformVoiceAction.php
- `Regeln` --references--> `RemoteControl`  [INFERRED]
  CLAUDE.md → app/Actions/Remote/RemoteControl.php

## Import Cycles
- 2-file cycle: `resources/js/components/ui/badge/Badge.vue -> resources/js/components/ui/badge/index.ts -> resources/js/components/ui/badge/Badge.vue`
- 2-file cycle: `resources/js/components/ui/alert/Alert.vue -> resources/js/components/ui/alert/index.ts -> resources/js/components/ui/alert/Alert.vue`
- 2-file cycle: `resources/js/components/ui/button/Button.vue -> resources/js/components/ui/button/index.ts -> resources/js/components/ui/button/Button.vue`
- 3-file cycle: `resources/js/components/ui/sidebar/SidebarMenuButton.vue -> resources/js/components/ui/sidebar/SidebarMenuButtonChild.vue -> resources/js/components/ui/sidebar/index.ts -> resources/js/components/ui/sidebar/SidebarMenuButton.vue`

## Communities (178 total, 66 thin omitted)

### Community 0 - "Folder"
Cohesion: 0.09
Nodes (12): {closure#1}(), DeleteFolder, SaveFolder, {closure#1}(), WrapInNewFolder, {closure#4}(), {closure#8}(), {closure#2}() (+4 more)

### Community 2 - "Board"
Cohesion: 0.21
Nodes (6): {closure#5}(), {closure#1}(), BoardController, {closure#1}(), {closure#1}(), Board

### Community 3 - "reka-ui"
Cohesion: 0.03
Nodes (50): reka-ui, emits, forwarded, props, props, props, emits, forwarded (+42 more)

### Community 4 - "Illuminate\Foundation\Http\FormRequest"
Cohesion: 0.06
Nodes (11): CreateNewUser, ResetUserPassword, PasswordValidationRules, ProfileValidationRules, SecurityController, BoardRequest, NoteRequest, PasswordUpdateRequest (+3 more)

### Community 5 - "button/index.ts"
Cohesion: 0.06
Nodes (25): @laravel/passkeys, formAction, open, props, passwordInput, emit, name, { register, isLoading, error, isSupported } (+17 more)

### Community 6 - "@vueuse/core"
Cohesion: 0.06
Nodes (24): @vueuse/core, delegatedProps, emits, forwarded, props, delegatedProps, forwardedProps, props (+16 more)

### Community 8 - "@vueuse/core"
Cohesion: 0.06
Nodes (27): navigationMenuTriggerStyle, delegatedProps, emits, forwarded, props, delegatedProps, emits, forwarded (+19 more)

### Community 9 - "GalaxyView.vue"
Cohesion: 0.04
Nodes (47): autoRotate, bornAfter(), card, choose(), collapsed, container, dayLabel(), expandTo() (+39 more)

### Community 10 - "Edit.vue"
Cohesion: 0.05
Nodes (47): vue-sonner@^2.0.0, vue-sonner, editorText(), cleanTitle(), firstLine(), boardHref, body, confirmDelete (+39 more)

### Community 11 - "Illuminate\Contracts\JsonSchema\JsonSchema"
Cohesion: 0.12
Nodes (11): ClaudeContext, CreateFolder, CreateNote, DeleteFolder, DeleteNote, GetNote, ListBoards, ListFolders (+3 more)

### Community 12 - "EditorToolbar.vue"
Cohesion: 0.07
Nodes (29): checklist, copySelection(), cursorPlaced, dictating, emit, formatButtons, formatOpen, insertDictated() (+21 more)

### Community 13 - "VoiceCommand.vue"
Cohesion: 0.06
Nodes (57): busy, cancel(), canListen, Choice, choices, choose(), close(), collapse() (+49 more)

### Community 14 - "useAppearance.ts"
Cohesion: 0.19
Nodes (15): { appearance, updateAppearance }, tabs, appearance, getStoredAppearance(), handleSystemThemeChange(), initializeTheme(), LIGHT_ONLY_THEMES, mediaQuery() (+7 more)

### Community 15 - "app.ts"
Cohesion: 0.38
Nodes (3): { title = '', description = '' }, initializeFlashToast(), FlashToast

### Community 16 - "boards/Show.vue"
Cohesion: 0.07
Nodes (33): backHref, BoardLink, bringToFront(), byId, Card, cards, clampScale(), computeRoutes() (+25 more)

### Community 17 - "SystemTest.php"
Cohesion: 0.11
Nodes (4): {closure#5}(), GET /(), {closure#12}(), {closure#14}()

### Community 18 - "FolderDialog.vue"
Cohesion: 0.08
Nodes (25): emit, open, color, customColor, formAction, open, props, title (+17 more)

### Community 19 - "SelectContent.vue"
Cohesion: 0.05
Nodes (25): emits, forwarded, props, delegatedProps, emits, forwarded, props, props (+17 more)

### Community 20 - "VoiceWriteTest.php"
Cohesion: 0.32
Nodes (15): {closure#1}(), {closure#10}(), {closure#11}(), {closure#12}(), {closure#13}(), {closure#2}(), {closure#3}(), {closure#4}() (+7 more)

### Community 21 - "devDependencies"
Cohesion: 0.15
Nodes (13): devDependencies, concurrently@^10.0.3, @types/node@^22.13.5, @types/three@0.187.0, typescript@^5.2.2, vite@npm:@voidzero-dev/vite-plus-core@1.4.0, vue-tsc@^3.3.13, concurrently (+5 more)

### Community 22 - "Illuminate\Http\JsonResponse"
Cohesion: 0.13
Nodes (7): Controller, {closure#1}(), {closure#3}(), GalaxyController, PaletteController, RemoteController, {closure#4}()

### Community 23 - "NoteHtml"
Cohesion: 0.11
Nodes (13): NoteHtml, {closure#2}(), {closure#1}(), {closure#3}(), {closure#6}(), {closure#1}(), {closure#2}(), {closure#3}() (+5 more)

### Community 24 - "vue"
Cohesion: 0.05
Nodes (49): vue, props, props, props, props, props, props, props (+41 more)

### Community 25 - "AppSidebarLayout.vue"
Cohesion: 0.13
Nodes (7): className, Props, props, Props, props, Props, AppVariant

### Community 26 - "Sidebar.vue"
Cohesion: 0.09
Nodes (15): emits, forwarded, props, props, delegatedProps, props, props, props (+7 more)

### Community 27 - "boardRouting.ts"
Cohesion: 0.13
Nodes (25): anchor(), Bezier, bezierAt(), catmullRom(), center(), densify(), hits(), inflate() (+17 more)

### Community 28 - "notes/Index.vue"
Cohesion: 0.04
Nodes (31): blockers(), expanded, page, props, creating, HIDDEN_ON, page, visible (+23 more)

### Community 30 - "@inertiajs/vue3"
Cohesion: 0.06
Nodes (21): @inertiajs/vue3, Props, { hasSetupData, clearTwoFactorAuthData }, showSetupModal, isRecoveryCodesVisible, recoveryCodeSectionRef, { recoveryCodesList, fetchRecoveryCodes, errors }, errors (+13 more)

### Community 33 - "dependencies"
Cohesion: 0.08
Nodes (24): dependencies, class-variance-authority@^0.7.1, clsx@^2.1.1, @fontsource-variable/bricolage-grotesque@^5.3.0, @inertiajs/vue3@^3.0.0, @laravel/passkeys@^0.2.0, @lucide/vue@^1.17.0, reka-ui@^2.9.8 (+16 more)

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
Cohesion: 0.11
Nodes (10): SystemController, ServerTasks, Galaxie, Grundlagen, Komfort, Roadmap, Später, Verknüpfen (+2 more)

### Community 46 - "bootstrap/app.php"
Cohesion: 0.06
Nodes (17): BoardList, NoteController, EnsureAdmin, HandleAppearance, {closure#2}(), HandleInertiaRequests, IntendedRedirect, {closure#1}() (+9 more)

### Community 48 - "@inertiajs/vue3"
Cohesion: 0.07
Nodes (16): Props, props, uniqueErrors, code, { copy, copied }, isOpen, modalConfig, pinInputContainerRef (+8 more)

### Community 49 - "Database\Factories\UserFactory"
Cohesion: 0.09
Nodes (5): BoardFactory, FolderFactory, NoteFactory, {closure#2}(), UserFactory

### Community 50 - "SidebarProvider.vue"
Cohesion: 0.14
Nodes (17): openPalette(), stop, emits, isMobile, open, openMobile, props, setOpen() (+9 more)

### Community 51 - "AppServiceProvider.php"
Cohesion: 0.14
Nodes (4): AppServiceProvider, {closure#1}(), {closure#2}(), FortifyServiceProvider

### Community 53 - "AppSidebar.vue"
Cohesion: 0.07
Nodes (21): activeId, activePath, isAdmin, { isCurrentUrl, isCurrentOrParentUrl }, page, { setOpenMobile }, showFolderDialog, Props (+13 more)

### Community 54 - "Breadcrumbs.vue"
Cohesion: 0.17
Nodes (3): Props, { breadcrumbs = [] }, BreadcrumbItem

### Community 56 - "vite.config.ts"
Cohesion: 0.15
Nodes (12): @inertiajs/vite@^3.0.0, laravel-vite-plugin@^3.0.0, @laravel/vite-plugin-wayfinder@^0.1.3, @tailwindcss/vite@^4.1.11, vite-plus@1.4.0, @vitejs/plugin-vue@^6.0.0, @inertiajs/vite, laravel-vite-plugin (+4 more)

### Community 57 - "now"
Cohesion: 0.15
Nodes (4): {closure#1}(), {closure#2}(), EmailVerificationTest, {closure#1}()

### Community 58 - "TestCase"
Cohesion: 0.13
Nodes (5): {closure#1}(), PasswordConfirmationTest, ExampleTest, ProfileUpdateTest, TestCase

### Community 59 - "ParagraphReorder.vue"
Cohesion: 0.14
Nodes (16): autoScroll(), changed, draggingKey, emit, { groups, gaps }, Item, items, list (+8 more)

### Community 61 - "CommandPalette.vue"
Cohesion: 0.07
Nodes (19): active, choose(), commands, found, go(), Item, items, onKey() (+11 more)

### Community 62 - "dragMove.ts"
Cohesion: 0.26
Nodes (12): attach(), autoScroll(), begin(), DragElement, DragSource, findTarget(), finish(), perform() (+4 more)

### Community 63 - "Note"
Cohesion: 0.06
Nodes (14): {closure#2}(), {closure#1}(), {closure#10}(), {closure#4}(), {closure#8}(), {closure#4}(), {closure#1}(), {closure#2}() (+6 more)

### Community 64 - "App\Models\Folder"
Cohesion: 0.11
Nodes (8): {closure#3}(), {closure#5}(), {closure#9}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#1}(), {closure#2}()

### Community 65 - "Appearance.vue"
Cohesion: 0.19
Nodes (10): applyTheme(), initializeThemes(), isLightOnly(), ThemeId, THEMES, choose(), current, page (+2 more)

### Community 66 - "@lucide/vue"
Cohesion: 0.09
Nodes (15): @lucide/vue, Props, Props, Props, Chapter, props, query, results (+7 more)

### Community 67 - "aliases"
Cohesion: 0.12
Nodes (15): aliases, components, composables, lib, ui, utils, iconLibrary, $schema (+7 more)

### Community 68 - "BoardController.php"
Cohesion: 0.09
Nodes (14): {closure#4}(), {closure#6}(), {closure#7}(), {closure#8}(), {closure#9}(), {closure#1}(), {closure#2}(), {closure#3}() (+6 more)

### Community 69 - "Illuminate\Database\Schema\Blueprint"
Cohesion: 0.15
Nodes (9): {closure#1}(), {closure#2}(), {closure#1}(), {closure#3}(), {closure#5}(), {closure#6}(), {closure#1}(), {closure#2}() (+1 more)

### Community 70 - "Checkbox.vue"
Cohesion: 0.33
Nodes (4): delegatedProps, emits, forwarded, props

### Community 72 - "AvatarFallback.vue"
Cohesion: 0.25
Nodes (4): props, delegatedProps, props, props

### Community 73 - "SidebarMenuSkeleton.vue"
Cohesion: 0.25
Nodes (4): props, width, props, SkeletonProps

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
Cohesion: 0.19
Nodes (12): {closure#10}(), {closure#11}(), {closure#13}(), {closure#14}(), {closure#3}(), {closure#4}(), {closure#6}(), {closure#7}() (+4 more)

### Community 82 - "WriteTool"
Cohesion: 0.29
Nodes (3): {closure#1}(), UpdateNote, WriteTool

### Community 83 - "UserInfo.vue"
Cohesion: 0.18
Nodes (9): { getInitials }, Props, props, showAvatar, getInitial(), getInitials(), useInitials(), UseInitialsReturn (+1 more)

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

### Community 89 - "LinkPreview"
Cohesion: 0.14
Nodes (8): {closure#1}(), LinkPreview, {closure#4}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), previewWith()

### Community 90 - "button/index.ts"
Cohesion: 0.09
Nodes (9): Props, { isCurrentOrParentUrl }, sidebarNavItems, App, busy, copied, disconnecting, props (+1 more)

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
Cohesion: 0.20
Nodes (13): advance(), buildLayout(), cloudRadius(), FolderNode, GalaxyFolder, GalaxyNote, kepler(), NoteNode (+5 more)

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
Cohesion: 0.20
Nodes (7): NotesFormat, Arbeitsweise, Befehle, CLAUDE.md – Notes, graphify, Regeln, Stack

### Community 118 - "sendJson"
Cohesion: 0.22
Nodes (10): sendJson(), xsrfToken(), connect(), finishGesture(), onPointerDown(), onPointerUp(), openNote(), pinchStart() (+2 more)

### Community 125 - "global.d.ts"
Cohesion: 0.12
Nodes (15): Auth, @inertiajs/core, InertiaConfig, vite/client, ImportMeta, ImportMetaEnv, vue, ComponentCustomProperties (+7 more)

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

### Community 162 - "noteEditor.ts"
Cohesion: 0.19
Nodes (13): Checklist, isBlankNode(), noteExtensions(), NoteLink, paragraphAround(), ParagraphGroups, paragraphGroups(), ParagraphMarks (+5 more)

### Community 163 - "Badge.vue"
Cohesion: 0.16
Nodes (10): class-variance-authority, props, props, props, alertVariants, AlertVariants, delegatedProps, props (+2 more)

### Community 165 - "Inertia\Response"
Cohesion: 0.10
Nodes (5): LinkPreviewController, ShareController, {closure#1}(), ConnectorController, ProfileController

### Community 166 - "2026_12_08_000001_add_galaxy_board.php"
Cohesion: 0.40
Nodes (3): {closure#1}(), {closure#2}(), up()

### Community 170 - "App\Http\Controllers\Transfer\TransferController"
Cohesion: 0.15
Nodes (4): ExportNotes, {closure#2}(), ImportNotes, TransferController

### Community 171 - "0001_01_01_000002_create_jobs_table.php"
Cohesion: 0.33
Nodes (3): {closure#1}(), {closure#2}(), {closure#3}()

### Community 172 - "SheetContent.vue"
Cohesion: 0.22
Nodes (7): delegatedProps, emits, forwarded, props, SheetContentProps, delegatedProps, props

## Knowledge Gaps
- **66 thin communities (<3 nodes) omitted from report** — run `graphify query` to explore isolated nodes.

## Suggested Questions
_Questions this graph is uniquely positioned to answer:_

- **Why does `Regeln` connect `Regeln` to `Folder`, `ParseVoiceCommand`, `Board`, `VoiceCommand.vue`, `SystemTest.php`, `Illuminate\Http\JsonResponse`, `NoteHtml`, `NotesKnowledge`, `noteEditor.ts`, `User`, `Inertia\Response`, `ClaudeFolderTest.php`, `App\Http\Controllers\Transfer\TransferController`, `ServerTasks`, `GalaxyScene`, `ParagraphReorder.vue`, `Note`, `PerformVoiceAction`, `WriteTool`, `settings.php`, `WriteToolsTest.php`, `galaxyScene.ts`, `galaxyLayout.ts`, `.handle`?**
  _High betweenness centrality (0.413) - this node is a cross-community bridge._
- **Are the 2 inferred relationships involving `Note` (e.g. with `.store()` and `.createClaudeFolder()`) actually correct?**
  _`Note` has 2 INFERRED edges - model-reasoned connections that need verification._
- **Should `Folder` be split into smaller, more focused modules?**
  _Cohesion score 0.0919661733615222 - nodes in this community are weakly interconnected._
- **Why does `vue` connect `vue` to `reka-ui`, `button/index.ts`, `@vueuse/core`, `@vueuse/core`, `GalaxyView.vue`, `Edit.vue`, `EditorToolbar.vue`, `VoiceCommand.vue`, `useAppearance.ts`, `boards/Show.vue`, `FolderDialog.vue`, `SelectContent.vue`, `AppSidebarLayout.vue`, `Sidebar.vue`, `notes/Index.vue`, `@inertiajs/vue3`, `dependencies`, `Badge.vue`, `package.json`, `InputOTPSlot.vue`, `transfer/Index.vue`, `SheetContent.vue`, `@inertiajs/vue3`, `SidebarProvider.vue`, `AppSidebar.vue`, `ParagraphReorder.vue`, `CommandPalette.vue`, `dragMove.ts`, `Appearance.vue`, `@lucide/vue`, `Checkbox.vue`, `AvatarFallback.vue`, `SidebarMenuSkeleton.vue`, `TooltipContent.vue`, `UserInfo.vue`, `button/index.ts`, `global.d.ts`?**
  _High betweenness centrality (0.208) - this node is a cross-community bridge._
- **Should `reka-ui` be split into smaller, more focused modules?**
  _Cohesion score 0.03420523138832998 - nodes in this community are weakly interconnected._
- **Why does `onAppCommand()` connect `VoiceCommand.vue` to `GalaxyView.vue`, `Edit.vue`, `Regeln`, `notes/Index.vue`, `@inertiajs/vue3`?**
  _High betweenness centrality (0.147) - this node is a cross-community bridge._
- **Should `Illuminate\Foundation\Http\FormRequest` be split into smaller, more focused modules?**
  _Cohesion score 0.0611764705882353 - nodes in this community are weakly interconnected._