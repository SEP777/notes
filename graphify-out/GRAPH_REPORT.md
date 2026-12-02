# Graph Report - notes  (2026-12-02)

## Corpus Check
- 473 files · ~139,280 words
- Verdict: corpus is large enough that graph structure adds value.
- Unclassified: 31 file(s) not represented in the graph (top: (none) 17, .service 4, .conf 2)

## Summary
- 3282 nodes · 6746 edges · 193 communities (130 shown, 63 thin omitted)
- Extraction: 96% EXTRACTED · 4% INFERRED · 0% AMBIGUOUS · INFERRED: 273 edges (avg confidence: 0.87)
- Token cost: 0 input · 0 output

## Graph Freshness
- Built from commit: `79c0a5cc`
- Run `git rev-parse HEAD` and compare to check if the graph is stale.
- Run `graphify update .` after code changes (no API cost).

## Community Hubs (Navigation)
- Folder
- ParseVoiceCommand
- Board
- reka-ui
- Illuminate\Foundation\Http\FormRequest
- button/index.ts
- @lucide/vue
- SystemTest.php
- @vueuse/core
- GalaxyView.vue
- Edit.vue
- Illuminate\Contracts\JsonSchema\JsonSchema
- EditorToolbar.vue
- VoiceCommand.vue
- @inertiajs/vue3
- calendar/Index.vue
- boards/Show.vue
- Attachment
- FolderDialog.vue
- SelectContent.vue
- workspace/Index.vue
- Illuminate\Http\Request
- save
- .sanitize
- vue
- types/index.ts
- Sidebar.vue
- boardRouting.ts
- notes/Index.vue
- TwoFactorRecoveryCodes.vue
- NotesKnowledge
- dependencies
- NoteList.vue
- ExportNotes
- VoiceWriteTest.php
- with
- PasswordResetTest
- package.json
- InputOTPSlot.vue
- transfer/Index.vue
- Notes auf den Server bringen
- compilerOptions
- performStep
- User
- ServerTasks
- Security.vue
- Database\Factories\UserFactory
- SidebarProvider.vue
- ServerTasks
- RegistrationTest.php
- NavUser.vue
- NoteProperties.vue
- GalaxyScene
- ExportNotes.php
- now
- Appearance.vue
- ParagraphReorder.vue
- App\Mcp\Tools\ShowInApp
- CommandPalette.vue
- dragMove.ts
- Note
- NoteTypes
- RemoteControl
- Roadmap
- aliases
- App\Models\Board
- Illuminate\Database\Schema\Blueprint
- TransferController.php
- PerformVoiceAction
- AvatarFallback.vue
- SidebarMenuSkeleton.vue
- @inertiajs/vue3
- Sprachbefehle
- TooltipContent.vue
- Notizen schreiben
- Claude verbinden
- scripts
- TestCase
- remoteCommands.ts
- Welcome.vue
- UserInfo.vue
- Pinwände
- composer.json
- require-dev
- updates
- ClaudeFolderTest.php
- LinkPreview
- Connector.vue
- Erste Schritte
- ConnectorTest.php
- TypedNotesTest.php
- require
- Galaxie
- Konto und Sicherheit
- Ordner
- Illuminate\Database\Migrations\Migration
- gridPath
- 2026_12_09_000001_add_template_to_folders.php
- WriteToolsTest.php
- galaxyScene.ts
- Button.vue
- NotesServerTest.php
- Administration
- config
- scripts
- linkPreview.ts
- CalendarTest.php
- App\Models\Folder
- 2026_12_06_000001_add_claude_permissions_and_remote_commands.php
- install-server.sh
- psr-4
- laravel
- 0001_01_01_000001_create_cache_table.php
- NoteTypeTest.php
- sendJson
- App\Mcp\Tools\ListEvents
- 2026_11_30_000001_create_folders_and_notes_tables.php
- 0001_01_01_000000_create_users_table.php
- 2026_12_04_000002_create_oauth_access_tokens_table.php
- 2026_12_04_000004_create_oauth_clients_table.php
- AuthenticationTest
- global.d.ts
- 2026_12_05_000001_add_theme_to_users_table.php
- DatabaseSeeder.php
- 2026_12_10_000001_add_claude_folder_to_users.php
- CLAUDE.md – Notes
- vite.config.ts
- pnpm-workspace.yaml
- PasswordResetTest.php
- noteEditor.ts
- FileBlockView.vue
- Import & Export
- Verschieben und Ordnen
- Suchen
- SecurityTest.php
- galaxy/Index.vue
- HelpTest.php
- Kalender
- Alert.vue
- Inertia\Response
- 2026_12_08_000001_add_galaxy_board.php
- devDependencies
- Database\Factories\UserFactory
- SheetContent.vue
- Note.php
- 0001_01_01_000002_create_jobs_table.php
- 2026_12_04_000003_create_oauth_refresh_tokens_table.php
- 2025_08_14_170933_add_two_factor_columns_to_users_table.php
- 2026_12_11_000001_add_markdown_to_notes.php
- Illuminate\Support\Facades\Schema
- 2026_12_04_000005_create_oauth_device_codes_table.php
- 2026_12_12_000001_add_type_to_notes.php
- cleanTitle
- DialogContent.vue
- resources_js_routes_notes_index
- Collapsible.vue
- ProfileUpdateTest
- 2026_12_13_000001_add_inbox_folder_to_users.php
- FolderRequest
- 2026_12_01_000001_add_custom_title_to_notes_table.php
- clsx
- Nebeneinander
- Dialog.vue

## God Nodes (most connected - your core abstractions)
1. `vue` - 149 edges
2. `User` - 106 edges
3. `cn()` - 94 edges
4. `reka-ui` - 78 edges
5. `Note` - 66 edges
6. `Regeln` - 65 edges
7. `@inertiajs/vue3` - 64 edges
8. `@lucide/vue` - 61 edges
9. `Folder` - 49 edges
10. `@vueuse/core` - 46 edges

## Surprising Connections (you probably didn't know these)
- `Komfort` --references--> `NoteHtml`  [INFERRED]
  ROADMAP.md → app/Support/NoteHtml.php
- `Später` --references--> `ServerTasks`  [INFERRED]
  ROADMAP.md → app/System/ServerTasks.php
- `Regeln` --references--> `isWorkspacePage()`  [INFERRED]
  CLAUDE.md → resources/js/lib/workspace.ts
- `Regeln` --references--> `interceptBesideClicks()`  [INFERRED]
  CLAUDE.md → resources/js/lib/workspace.ts
- `Regeln` --references--> `SaveFolder`  [INFERRED]
  CLAUDE.md → app/Actions/Folders/SaveFolder.php

## Import Cycles
- 2-file cycle: `resources/js/components/ui/badge/Badge.vue -> resources/js/components/ui/badge/index.ts -> resources/js/components/ui/badge/Badge.vue`
- 2-file cycle: `resources/js/components/ui/alert/Alert.vue -> resources/js/components/ui/alert/index.ts -> resources/js/components/ui/alert/Alert.vue`
- 2-file cycle: `resources/js/components/ui/button/Button.vue -> resources/js/components/ui/button/index.ts -> resources/js/components/ui/button/Button.vue`
- 3-file cycle: `resources/js/components/ui/sidebar/SidebarMenuButton.vue -> resources/js/components/ui/sidebar/SidebarMenuButtonChild.vue -> resources/js/components/ui/sidebar/index.ts -> resources/js/components/ui/sidebar/SidebarMenuButton.vue`

## Communities (193 total, 63 thin omitted)

### Community 0 - "Folder"
Cohesion: 0.08
Nodes (14): {closure#1}(), DeleteFolder, SaveFolder, {closure#1}(), WrapInNewFolder, {closure#4}(), {closure#8}(), {closure#2}() (+6 more)

### Community 1 - "ParseVoiceCommand"
Cohesion: 0.07
Nodes (19): {closure#1}(), {closure#2}(), {closure#5}(), {closure#6}(), {closure#7}(), ParseVoiceCommand, {closure#10}(), {closure#11}() (+11 more)

### Community 2 - "Board"
Cohesion: 0.10
Nodes (12): {closure#8}(), {closure#1}(), BoardController, {closure#1}(), {closure#1}(), LinkNotes, {closure#1}(), Board (+4 more)

### Community 3 - "reka-ui"
Cohesion: 0.04
Nodes (49): reka-ui, @vueuse/core, delegatedProps, forwardedProps, props, delegatedProps, forwardedProps, props (+41 more)

### Community 4 - "Illuminate\Foundation\Http\FormRequest"
Cohesion: 0.07
Nodes (9): ResetUserPassword, PasswordValidationRules, ProfileValidationRules, BoardRequest, WrapFolderRequest, PasswordUpdateRequest, ProfileDeleteRequest, ProfileUpdateRequest (+1 more)

### Community 5 - "button/index.ts"
Cohesion: 0.06
Nodes (22): @laravel/passkeys, passwordInput, emit, name, { register, isLoading, error, isSupported }, showForm, Props, props (+14 more)

### Community 6 - "@lucide/vue"
Cohesion: 0.09
Nodes (16): @lucide/vue, delegatedProps, emits, forwarded, props, delegatedProps, emits, forwarded (+8 more)

### Community 7 - "SystemTest.php"
Cohesion: 0.10
Nodes (5): CreateNewUser, {closure#5}(), GET /(), {closure#12}(), {closure#14}()

### Community 8 - "@vueuse/core"
Cohesion: 0.05
Nodes (32): class-variance-authority, delegatedProps, props, badgeVariants, BadgeVariants, navigationMenuTriggerStyle, delegatedProps, emits (+24 more)

### Community 9 - "GalaxyView.vue"
Cohesion: 0.04
Nodes (47): autoRotate, bornAfter(), card, choose(), collapsed, container, dayLabel(), expandTo() (+39 more)

### Community 10 - "Edit.vue"
Cohesion: 0.04
Nodes (35): applyType(), boardHref, body, changeProperties(), chooseType(), confirmDelete, deleting, exportFormats (+27 more)

### Community 11 - "Illuminate\Contracts\JsonSchema\JsonSchema"
Cohesion: 0.09
Nodes (13): {closure#2}(), NotesServer, CreateFolder, DeleteFolder, DeleteNote, GetBoard, GetNote, ListBoards (+5 more)

### Community 12 - "EditorToolbar.vue"
Cohesion: 0.07
Nodes (29): checklist, copySelection(), cursorPlaced, dictating, emit, formatButtons, formatOpen, insertDictated() (+21 more)

### Community 13 - "VoiceCommand.vue"
Cohesion: 0.08
Nodes (29): busy, canListen, Choice, choices, close(), expanded, flash, focusInput() (+21 more)

### Community 14 - "@inertiajs/vue3"
Cohesion: 0.13
Nodes (19): { appearance, updateAppearance }, tabs, appearance, getStoredAppearance(), handleSystemThemeChange(), initializeTheme(), LIGHT_ONLY_THEMES, mediaQuery() (+11 more)

### Community 15 - "calendar/Index.vue"
Cohesion: 0.11
Nodes (17): Birthday, byDay, CalendarEvent, creating, days, go(), isoDate(), monthDate (+9 more)

### Community 16 - "boards/Show.vue"
Cohesion: 0.07
Nodes (33): backHref, BoardLink, bringToFront(), byId, Card, cards, clampScale(), computeRoutes() (+25 more)

### Community 17 - "Attachment"
Cohesion: 0.11
Nodes (4): AttachmentController, Attachment, AttachmentPolicy, FilePreview

### Community 18 - "FolderDialog.vue"
Cohesion: 0.07
Nodes (28): formAction, open, props, emit, open, color, customColor, formAction (+20 more)

### Community 19 - "SelectContent.vue"
Cohesion: 0.06
Nodes (19): emits, forwarded, props, delegatedProps, emits, forwarded, props, props (+11 more)

### Community 20 - "workspace/Index.vue"
Cohesion: 0.09
Nodes (32): addTab(), appPath(), closeColumn(), closeTab(), interceptBesideClicks(), isWorkspacePage(), load(), maxColumns() (+24 more)

### Community 21 - "Illuminate\Http\Request"
Cohesion: 0.06
Nodes (19): BoardList, ConnectorController, EnsureAdmin, HandleAppearance, {closure#2}(), HandleInertiaRequests, IntendedRedirect, {closure#1}() (+11 more)

### Community 22 - "save"
Cohesion: 0.18
Nodes (14): vue-sonner@^2.0.0, vue-sonner, dirty(), makeTemplate(), moveTo(), onBeforeUnload(), onHidden(), openBesideNote() (+6 more)

### Community 23 - ".sanitize"
Cohesion: 0.08
Nodes (24): {closure#2}(), NoteHtml, {closure#2}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), {closure#6}() (+16 more)

### Community 24 - "vue"
Cohesion: 0.04
Nodes (50): vue, props, props, props, props, props, props, props (+42 more)

### Community 25 - "types/index.ts"
Cohesion: 0.08
Nodes (12): className, Props, props, Props, Props, Props, stops, { breadcrumbs = [] } (+4 more)

### Community 26 - "Sidebar.vue"
Cohesion: 0.09
Nodes (15): emits, forwarded, props, props, delegatedProps, props, props, props (+7 more)

### Community 27 - "boardRouting.ts"
Cohesion: 0.13
Nodes (25): anchor(), Bezier, bezierAt(), catmullRom(), center(), densify(), hits(), inflate() (+17 more)

### Community 28 - "notes/Index.vue"
Cohesion: 0.05
Nodes (28): props, style, blockers(), expanded, page, props, descendantIds(), folderDropBlockers() (+20 more)

### Community 30 - "TwoFactorRecoveryCodes.vue"
Cohesion: 0.04
Nodes (28): Props, props, uniqueErrors, { hasSetupData, clearTwoFactorAuthData }, showSetupModal, isRecoveryCodesVisible, recoveryCodeSectionRef, { recoveryCodesList, fetchRecoveryCodes, errors } (+20 more)

### Community 33 - "dependencies"
Cohesion: 0.07
Nodes (28): dependencies, class-variance-authority@^0.7.1, @fontsource/instrument-sans@^5.3.0, @fontsource-variable/bricolage-grotesque@^5.3.0, @inertiajs/vue3@^3.0.0, @laravel/passkeys@^0.2.0, @lucide/vue@^1.17.0, reka-ui@^2.9.8 (+20 more)

### Community 34 - "NoteList.vue"
Cohesion: 0.18
Nodes (9): typeIcons, formatListDate(), formatLongDate(), long, short, startOfDay(), time, weekday (+1 more)

### Community 37 - "VoiceWriteTest.php"
Cohesion: 0.32
Nodes (15): {closure#1}(), {closure#10}(), {closure#11}(), {closure#12}(), {closure#13}(), {closure#2}(), {closure#3}(), {closure#4}() (+7 more)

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
Nodes (17): 1. DNS, 2. Installationsskript auf den Server kopieren und starten, 3. Konto anlegen, Claude-Connector, Einmalig: Installation, Mikrofon für Sprachbefehle, Nebeneinander und PDF-Vorschau (Einbetten erlauben), Notes auf den Server bringen (+9 more)

### Community 44 - "compilerOptions"
Cohesion: 0.10
Nodes (20): compilerOptions, allowJs, esModuleInterop, forceConsistentCasingInFileNames, isolatedModules, jsx, jsxImportSource, lib (+12 more)

### Community 45 - "performStep"
Cohesion: 0.22
Nodes (18): cancel(), choose(), collapse(), confirmPending(), done(), failed(), listenForAnswer(), performStep() (+10 more)

### Community 46 - "User"
Cohesion: 0.13
Nodes (4): {closure#2}(), {closure#3}(), User, FolderPolicy

### Community 47 - "ServerTasks"
Cohesion: 0.17
Nodes (3): SystemController, ServerTasks, {closure#1}()

### Community 48 - "Security.vue"
Cohesion: 0.12
Nodes (8): Props, Props, Props, props, Auth, Passkey, TwoFactorConfigContent, User

### Community 49 - "Database\Factories\UserFactory"
Cohesion: 0.12
Nodes (3): BoardFactory, FolderFactory, NoteFactory

### Community 50 - "SidebarProvider.vue"
Cohesion: 0.14
Nodes (17): openPalette(), stop, emits, isMobile, open, openMobile, props, setOpen() (+9 more)

### Community 51 - "ServerTasks"
Cohesion: 0.15
Nodes (4): AppServiceProvider, {closure#1}(), {closure#2}(), FortifyServiceProvider

### Community 53 - "NavUser.vue"
Cohesion: 0.09
Nodes (12): activeId, activePath, isAdmin, { isCurrentUrl, isCurrentOrParentUrl }, page, { setOpenMobile }, showFolderDialog, Props (+4 more)

### Community 54 - "NoteProperties.vue"
Cohesion: 0.11
Nodes (17): addRef(), addValue(), drafts, emit, fields, icons, ids(), onDraftKey() (+9 more)

### Community 55 - "GalaxyScene"
Cohesion: 0.10
Nodes (6): ageGlow(), GalaxyLayout, Vec3, GalaxyScene, glowTexture(), ringTexture()

### Community 56 - "ExportNotes.php"
Cohesion: 0.09
Nodes (16): {closure#10}(), {closure#11}(), {closure#12}(), {closure#6}(), {closure#7}(), {closure#9}(), {closure#1}(), {closure#2}() (+8 more)

### Community 57 - "now"
Cohesion: 0.15
Nodes (6): {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), EmailVerificationTest, {closure#1}()

### Community 58 - "Appearance.vue"
Cohesion: 0.21
Nodes (9): applyTheme(), initializeThemes(), isLightOnly(), ThemeId, THEMES, choose(), current, page (+1 more)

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
Cohesion: 0.07
Nodes (12): {closure#2}(), {closure#1}(), {closure#4}(), {closure#1}(), {closure#2}(), {closure#3}(), Note, NotePolicy (+4 more)

### Community 64 - "NoteTypes"
Cohesion: 0.12
Nodes (6): {closure#3}(), NotesFormat, NoteRequest, {closure#1}(), NoteTypes, Regeln

### Community 66 - "Roadmap"
Cohesion: 0.20
Nodes (9): Danach, Galaxie, Grundlagen, Komfort, Nebeneinander, Roadmap, Später, Verknüpfen (+1 more)

### Community 67 - "aliases"
Cohesion: 0.12
Nodes (15): aliases, components, composables, lib, ui, utils, iconLibrary, $schema (+7 more)

### Community 68 - "App\Models\Board"
Cohesion: 0.09
Nodes (4): {closure#2}(), {closure#1}(), BoardLink, BoardNote

### Community 69 - "Illuminate\Database\Schema\Blueprint"
Cohesion: 0.15
Nodes (9): {closure#1}(), {closure#2}(), {closure#1}(), {closure#3}(), {closure#5}(), {closure#6}(), {closure#1}(), {closure#2}() (+1 more)

### Community 72 - "AvatarFallback.vue"
Cohesion: 0.25
Nodes (4): props, delegatedProps, props, props

### Community 73 - "SidebarMenuSkeleton.vue"
Cohesion: 0.25
Nodes (4): props, width, props, SkeletonProps

### Community 74 - "@inertiajs/vue3"
Cohesion: 0.21
Nodes (8): Props, Chapter, props, query, results, snippet(), terms, ChapterLink

### Community 75 - "Sprachbefehle"
Cohesion: 0.17
Nodes (11): Anlegen, schreiben und ändern, Auch über Claude, Datenschutz, Diktieren in einer Notiz, Gut zu wissen, Mehrere Befehle in einem Satz, Nur in der Galaxie, So geht's (+3 more)

### Community 76 - "TooltipContent.vue"
Cohesion: 0.10
Nodes (12): delegatedProps, { isMobile, state }, props, emits, forwarded, props, delegatedProps, emits (+4 more)

### Community 77 - "Notizen schreiben"
Cohesion: 0.11
Nodes (18): Absätze umsortieren, Als Markdown interpretieren, Anheften, Automatisches Speichern, Checklisten, Formatieren, Fotos und Dateien, Links mit Vorschau (+10 more)

### Community 78 - "Claude verbinden"
Cohesion: 0.17
Nodes (11): Claude verbinden, Der Claude-Ordner – was Claude immer wissen soll, Die Werkzeuge im Überblick, Einrichten, In der offenen App zeigen, Notizen verbinden lassen, Personen und Termine, Sicherheit (+3 more)

### Community 79 - "scripts"
Cohesion: 0.15
Nodes (13): scripts, ci:check, dev, lint, lint:check, post-autoload-dump, post-create-project-cmd, post-root-package-install (+5 more)

### Community 80 - "TestCase"
Cohesion: 0.18
Nodes (4): {closure#1}(), PasswordConfirmationTest, ExampleTest, TestCase

### Community 81 - "remoteCommands.ts"
Cohesion: 0.14
Nodes (9): AppCommand, Handler, handlers, provideViewContext(), startRemotePolling(), poll(), ViewContext, viewContext() (+1 more)

### Community 82 - "Welcome.vue"
Cohesion: 0.10
Nodes (16): @inertiajs/vue3, Props, page, DemoFolder, DemoNote, demoTree, features, openFolders (+8 more)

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

### Community 88 - "ClaudeFolderTest.php"
Cohesion: 0.29
Nodes (7): {closure#1}(), {closure#2}(), {closure#4}(), {closure#5}(), {closure#6}(), {closure#7}(), instructionsFor()

### Community 89 - "LinkPreview"
Cohesion: 0.09
Nodes (8): LinkPreviewController, {closure#1}(), LinkPreview, {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), previewWith()

### Community 90 - "Connector.vue"
Cohesion: 0.07
Nodes (17): Props, currentUrlReactive, page, useCurrentUrl(), isCurrentOrParentUrl(), isCurrentUrl(), whenCurrentUrl(), UseCurrentUrlReturn (+9 more)

### Community 91 - "Erste Schritte"
Cohesion: 0.29
Nodes (6): Als App auf den Home-Bildschirm, Anmelden, Die erste Notiz, Die Seitenleiste, Die Startseite, Erste Schritte

### Community 92 - "ConnectorTest.php"
Cohesion: 0.17
Nodes (5): {closure#1}(), {closure#3}(), {closure#5}(), {closure#9}(), connectedClient()

### Community 93 - "TypedNotesTest.php"
Cohesion: 0.15
Nodes (9): CreateNote, UpdateNote, WriteTool, {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}() (+1 more)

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
Cohesion: 0.14
Nodes (19): advance(), buildLayout(), cloudRadius(), CORE_HOLE, FolderNode, G_NOTES, kepler(), NoteNode (+11 more)

### Community 103 - "Button.vue"
Cohesion: 0.50
Nodes (4): Props, props, buttonVariants, ButtonVariants

### Community 104 - "NotesServerTest.php"
Cohesion: 0.19
Nodes (7): audiNotes(), {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), {closure#6}()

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
Cohesion: 0.13
Nodes (14): fetchLinkPreview(), firstUrl(), LinkPreview, loneUrl(), editorText(), addLinkPreview(), attachFiles(), chooseLink() (+6 more)

### Community 109 - "CalendarTest.php"
Cohesion: 0.17
Nodes (4): {closure#1}(), calendarEvent(), {closure#1}(), {closure#5}()

### Community 110 - "App\Models\Folder"
Cohesion: 0.11
Nodes (9): {closure#10}(), {closure#5}(), {closure#8}(), {closure#9}(), NoteController, {closure#2}(), {closure#3}(), {closure#4}() (+1 more)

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
Nodes (5): {closure#5}(), {closure#6}(), {closure#8}(), {closure#9}(), person()

### Community 118 - "sendJson"
Cohesion: 0.22
Nodes (10): sendJson(), xsrfToken(), connect(), finishGesture(), onPointerDown(), onPointerUp(), openNote(), pinchStart() (+2 more)

### Community 119 - "App\Mcp\Tools\ListEvents"
Cohesion: 0.18
Nodes (5): CalendarController, {closure#1}(), ListEvents, Calendar, Notizen mit Typ und Eigenschaften

### Community 121 - "0001_01_01_000000_create_users_table.php"
Cohesion: 0.33
Nodes (3): {closure#1}(), {closure#2}(), {closure#3}()

### Community 125 - "global.d.ts"
Cohesion: 0.12
Nodes (16): @inertiajs/core, InertiaConfig, vite/client, ImportMeta, ImportMetaEnv, vue, ComponentCustomProperties, GlobalDirectives (+8 more)

### Community 129 - "CLAUDE.md – Notes"
Cohesion: 0.33
Nodes (5): Arbeitsweise, Befehle, CLAUDE.md – Notes, graphify, Stack

### Community 130 - "vite.config.ts"
Cohesion: 0.15
Nodes (12): @inertiajs/vite@^3.0.0, laravel-vite-plugin@^3.0.0, @laravel/vite-plugin-wayfinder@^0.1.3, @tailwindcss/vite@^4.1.11, vite-plus@1.4.0, @vitejs/plugin-vue@^6.0.0, @inertiajs/vite, laravel-vite-plugin (+4 more)

### Community 134 - "noteEditor.ts"
Cohesion: 0.15
Nodes (16): @tiptap/core@3.33.1, @tiptap/core, Checklist, FileBlock, isBlankNode(), joinParagraphs(), noteExtensions(), NoteLink (+8 more)

### Community 155 - "FileBlockView.vue"
Cohesion: 0.16
Nodes (11): editable, failed, info, name, props, wide, ACCEPT, AttachmentInfo (+3 more)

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

### Community 162 - "Kalender"
Cohesion: 0.33
Nodes (5): Geburtstage, Kalender, Monat und Tag, Per Sprache oder über Claude, Termin anlegen

### Community 163 - "Alert.vue"
Cohesion: 0.28
Nodes (5): props, props, props, alertVariants, AlertVariants

### Community 165 - "Inertia\Response"
Cohesion: 0.07
Nodes (5): Controller, ShareController, {closure#1}(), ProfileController, SecurityController

### Community 166 - "2026_12_08_000001_add_galaxy_board.php"
Cohesion: 0.40
Nodes (3): {closure#1}(), {closure#2}(), up()

### Community 167 - "devDependencies"
Cohesion: 0.15
Nodes (13): devDependencies, concurrently@^10.0.3, @types/node@^22.13.5, @types/three@0.187.0, typescript@^5.2.2, vite@npm:@voidzero-dev/vite-plus-core@1.4.0, vue-tsc@^3.3.13, concurrently (+5 more)

### Community 169 - "SheetContent.vue"
Cohesion: 0.22
Nodes (7): delegatedProps, emits, forwarded, props, SheetContentProps, delegatedProps, props

### Community 170 - "Note.php"
Cohesion: 0.09
Nodes (9): {closure#4}(), {closure#2}(), {closure#1}(), {closure#3}(), {closure#11}(), {closure#5}(), {closure#8}(), {closure#9}() (+1 more)

### Community 171 - "0001_01_01_000002_create_jobs_table.php"
Cohesion: 0.33
Nodes (3): {closure#1}(), {closure#2}(), {closure#3}()

### Community 179 - "cleanTitle"
Cohesion: 0.29
Nodes (7): cleanTitle(), firstLine(), extensions, headTitle, isBlank, tidyTitle(), titlePlaceholder

### Community 180 - "DialogContent.vue"
Cohesion: 0.25
Nodes (6): delegatedProps, emits, forwarded, props, delegatedProps, props

### Community 181 - "resources_js_routes_notes_index"
Cohesion: 0.25
Nodes (4): creating, HIDDEN_ON, page, visible

### Community 182 - "Collapsible.vue"
Cohesion: 0.22
Nodes (5): emits, forwarded, props, props, props

### Community 189 - "clsx"
Cohesion: 0.33
Nodes (4): clsx@^2.1.1, tailwindcss@^4.1.1, clsx, tailwindcss

### Community 190 - "Nebeneinander"
Cohesion: 0.50
Nodes (3): Nebeneinander, Tabs und Spalten, Öffnen

### Community 191 - "Dialog.vue"
Cohesion: 0.50
Nodes (3): emits, forwarded, props

## Knowledge Gaps
- **63 thin communities (<3 nodes) omitted from report** — run `graphify query` to explore isolated nodes.

## Suggested Questions
_Questions this graph is uniquely positioned to answer:_

- **Why does `Regeln` connect `NoteTypes` to `Folder`, `CLAUDE.md – Notes`, `ParseVoiceCommand`, `Board`, `noteEditor.ts`, `SystemTest.php`, `Illuminate\Contracts\JsonSchema\JsonSchema`, `Attachment`, `workspace/Index.vue`, `.sanitize`, `NotesKnowledge`, `galaxy/Index.vue`, `ExportNotes`, `Inertia\Response`, `performStep`, `User`, `ServerTasks`, `GalaxyScene`, `ExportNotes.php`, `Note`, `RemoteControl`, `PerformVoiceAction`, `remoteCommands.ts`, `ClaudeFolderTest.php`, `TypedNotesTest.php`, `galaxyScene.ts`, `CalendarTest.php`, `App\Models\Folder`, `App\Mcp\Tools\ListEvents`?**
  _High betweenness centrality (0.444) - this node is a cross-community bridge._
- **Should `Folder` be split into smaller, more focused modules?**
  _Cohesion score 0.08078431372549019 - nodes in this community are weakly interconnected._
- **Why does `vue` connect `vue` to `reka-ui`, `button/index.ts`, `@lucide/vue`, `@vueuse/core`, `GalaxyView.vue`, `Edit.vue`, `EditorToolbar.vue`, `VoiceCommand.vue`, `@inertiajs/vue3`, `calendar/Index.vue`, `boards/Show.vue`, `FolderDialog.vue`, `SelectContent.vue`, `workspace/Index.vue`, `types/index.ts`, `Sidebar.vue`, `FileBlockView.vue`, `notes/Index.vue`, `TwoFactorRecoveryCodes.vue`, `galaxy/Index.vue`, `dependencies`, `Alert.vue`, `package.json`, `InputOTPSlot.vue`, `SheetContent.vue`, `transfer/Index.vue`, `SidebarProvider.vue`, `DialogContent.vue`, `NavUser.vue`, `NoteProperties.vue`, `resources_js_routes_notes_index`, `Appearance.vue`, `ParagraphReorder.vue`, `CommandPalette.vue`, `dragMove.ts`, `AvatarFallback.vue`, `SidebarMenuSkeleton.vue`, `@inertiajs/vue3`, `TooltipContent.vue`, `Welcome.vue`, `UserInfo.vue`, `Connector.vue`, `Button.vue`, `global.d.ts`?**
  _High betweenness centrality (0.190) - this node is a cross-community bridge._
- **Should `ParseVoiceCommand` be split into smaller, more focused modules?**
  _Cohesion score 0.0650103519668737 - nodes in this community are weakly interconnected._
- **Why does `onAppCommand()` connect `galaxy/Index.vue` to `NoteTypes`, `GalaxyView.vue`, `Edit.vue`, `remoteCommands.ts`, `workspace/Index.vue`, `notes/Index.vue`?**
  _High betweenness centrality (0.159) - this node is a cross-community bridge._
- **Should `Board` be split into smaller, more focused modules?**
  _Cohesion score 0.10099573257467995 - nodes in this community are weakly interconnected._
- **Should `reka-ui` be split into smaller, more focused modules?**
  _Cohesion score 0.041025641025641026 - nodes in this community are weakly interconnected._