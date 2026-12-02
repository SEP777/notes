# Graph Report - notes  (2026-12-02)

## Corpus Check
- 469 files · ~136,187 words
- Verdict: corpus is large enough that graph structure adds value.
- Unclassified: 31 file(s) not represented in the graph (top: (none) 17, .service 4, .conf 2)

## Summary
- 3225 nodes · 6614 edges · 187 communities (129 shown, 58 thin omitted)
- Extraction: 96% EXTRACTED · 4% INFERRED · 0% AMBIGUOUS · INFERRED: 267 edges (avg confidence: 0.88)
- Token cost: 0 input · 0 output

## Graph Freshness
- Built from commit: `ba2d1fab`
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
- FolderTree.vue
- bootstrap/app.php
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
- TransferTest.php
- VoiceWriteTest.php
- with
- PasswordResetTest
- package.json
- InputOTPSlot.vue
- transfer/Index.vue
- Notes auf den Server bringen
- compilerOptions
- NoteRequest
- User
- ServerTasks
- @inertiajs/vue3
- Database\Factories\UserFactory
- SidebarProvider.vue
- ServerTasks
- RegistrationTest.php
- NavUser.vue
- NoteProperties.vue
- GalaxyScene
- ExportNotes.php
- now
- PerformVoiceAction.php
- ParagraphReorder.vue
- App\Mcp\Tools\ShowInApp
- System.vue
- dragMove.ts
- Note
- NoteTypes
- Illuminate\Http\Request
- NoteHtml.php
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
- Inertia\Response
- Welcome.vue
- UserInfo.vue
- Pinwände
- composer.json
- require-dev
- updates
- ClaudeFolderTest.php
- LinkPreview
- CommandPalette.vue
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
- PasskeyRegister.vue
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
- 2026_11_27_000001_add_is_admin_to_users_table.php
- 2026_11_30_000001_create_folders_and_notes_tables.php
- 0001_01_01_000000_create_users_table.php
- Illuminate\Support\Facades\Schema
- 2026_12_04_000004_create_oauth_clients_table.php
- AuthenticationTest
- global.d.ts
- 2026_12_05_000001_add_theme_to_users_table.php
- DatabaseSeeder.php
- 2026_12_10_000001_add_claude_folder_to_users.php
- CLAUDE.md – Notes
- AttachmentTest.php
- pnpm-workspace.yaml
- noteEditor.ts
- FileBlockView.vue
- Import & Export
- Verschieben und Ordnen
- Suchen
- SecurityTest.php
- galaxy/Index.vue
- Kalender
- Alert.vue
- Illuminate\Http\RedirectResponse
- 2026_12_08_000001_add_galaxy_board.php
- useCurrentUrl.ts
- SheetContent.vue
- MarkdownNoteTest.php
- 0001_01_01_000002_create_jobs_table.php
- 2026_12_04_000003_create_oauth_refresh_tokens_table.php
- 2025_08_14_170933_add_two_factor_columns_to_users_table.php
- 2026_12_11_000001_add_markdown_to_notes.php
- 2026_12_04_000001_create_oauth_auth_codes_table.php
- 2026_12_04_000005_create_oauth_device_codes_table.php
- 2026_12_12_000001_add_type_to_notes.php
- cleanTitle
- dialog/index.ts
- resources_js_routes_notes_index
- FolderTemplateTest.php
- BoardRequest
- 2026_12_13_000001_add_inbox_folder_to_users.php
- Note.php

## God Nodes (most connected - your core abstractions)
1. `vue` - 147 edges
2. `User` - 106 edges
3. `cn()` - 94 edges
4. `reka-ui` - 78 edges
5. `Note` - 66 edges
6. `Regeln` - 64 edges
7. `@inertiajs/vue3` - 62 edges
8. `@lucide/vue` - 60 edges
9. `Folder` - 49 edges
10. `@vueuse/core` - 46 edges

## Surprising Connections (you probably didn't know these)
- `Komfort` --references--> `NoteHtml`  [INFERRED]
  ROADMAP.md → app/Support/NoteHtml.php
- `Später` --references--> `ServerTasks`  [INFERRED]
  ROADMAP.md → app/System/ServerTasks.php
- `Regeln` --references--> `GalaxyController`  [INFERRED]
  CLAUDE.md → app/Http/Controllers/GalaxyController.php
- `Regeln` --references--> `AttachmentController`  [INFERRED]
  CLAUDE.md → app/Http/Controllers/Notes/AttachmentController.php
- `Regeln` --references--> `Attachment`  [INFERRED]
  CLAUDE.md → app/Models/Attachment.php

## Import Cycles
- 2-file cycle: `resources/js/components/ui/badge/Badge.vue -> resources/js/components/ui/badge/index.ts -> resources/js/components/ui/badge/Badge.vue`
- 2-file cycle: `resources/js/components/ui/alert/Alert.vue -> resources/js/components/ui/alert/index.ts -> resources/js/components/ui/alert/Alert.vue`
- 2-file cycle: `resources/js/components/ui/button/Button.vue -> resources/js/components/ui/button/index.ts -> resources/js/components/ui/button/Button.vue`
- 3-file cycle: `resources/js/components/ui/sidebar/SidebarMenuButton.vue -> resources/js/components/ui/sidebar/SidebarMenuButtonChild.vue -> resources/js/components/ui/sidebar/index.ts -> resources/js/components/ui/sidebar/SidebarMenuButton.vue`

## Communities (187 total, 58 thin omitted)

### Community 0 - "Folder"
Cohesion: 0.12
Nodes (9): {closure#1}(), {closure#1}(), WrapInNewFolder, {closure#2}(), {closure#3}(), FolderController, {closure#2}(), Folder (+1 more)

### Community 1 - "ParseVoiceCommand"
Cohesion: 0.10
Nodes (6): {closure#1}(), {closure#2}(), {closure#5}(), {closure#6}(), {closure#7}(), ParseVoiceCommand

### Community 2 - "Board"
Cohesion: 0.15
Nodes (7): {closure#8}(), {closure#1}(), BoardController, {closure#1}(), Board, BoardPolicy, {closure#26}()

### Community 3 - "reka-ui"
Cohesion: 0.05
Nodes (37): reka-ui, emits, forwarded, props, props, props, emits, forwarded (+29 more)

### Community 4 - "Illuminate\Foundation\Http\FormRequest"
Cohesion: 0.06
Nodes (10): CreateNewUser, ResetUserPassword, PasswordValidationRules, ProfileValidationRules, FolderRequest, WrapFolderRequest, PasswordUpdateRequest, ProfileDeleteRequest (+2 more)

### Community 5 - "button/index.ts"
Cohesion: 0.06
Nodes (18): Props, props, { verify, isLoading, error, isSupported }, inputRef, props, showPassword, Props, emits (+10 more)

### Community 6 - "@lucide/vue"
Cohesion: 0.07
Nodes (20): @lucide/vue, delegatedProps, emits, forwarded, props, delegatedProps, emits, forwarded (+12 more)

### Community 7 - "SystemTest.php"
Cohesion: 0.11
Nodes (4): {closure#5}(), GET /(), {closure#12}(), {closure#14}()

### Community 8 - "@vueuse/core"
Cohesion: 0.05
Nodes (35): class-variance-authority, @vueuse/core, delegatedProps, props, badgeVariants, BadgeVariants, delegatedProps, props (+27 more)

### Community 9 - "GalaxyView.vue"
Cohesion: 0.04
Nodes (47): autoRotate, bornAfter(), card, choose(), collapsed, container, dayLabel(), expandTo() (+39 more)

### Community 10 - "Edit.vue"
Cohesion: 0.04
Nodes (33): applyType(), boardHref, body, chooseType(), confirmDelete, deleting, exportFormats, fileInput (+25 more)

### Community 11 - "Illuminate\Contracts\JsonSchema\JsonSchema"
Cohesion: 0.13
Nodes (9): ClaudeContext, GetBoard, GetNote, ListBoards, ListEvents, ListFolders, ListNotes, SearchNotes (+1 more)

### Community 12 - "EditorToolbar.vue"
Cohesion: 0.07
Nodes (29): checklist, copySelection(), cursorPlaced, dictating, emit, formatButtons, formatOpen, insertDictated() (+21 more)

### Community 13 - "VoiceCommand.vue"
Cohesion: 0.06
Nodes (56): busy, cancel(), canListen, Choice, choices, choose(), close(), collapse() (+48 more)

### Community 14 - "@inertiajs/vue3"
Cohesion: 0.10
Nodes (28): @inertiajs/vue3, { appearance, updateAppearance }, tabs, appearance, getStoredAppearance(), handleSystemThemeChange(), initializeTheme(), LIGHT_ONLY_THEMES (+20 more)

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
Cohesion: 0.08
Nodes (27): formAction, open, props, emit, open, passwordInput, color, customColor (+19 more)

### Community 19 - "SelectContent.vue"
Cohesion: 0.06
Nodes (19): emits, forwarded, props, delegatedProps, emits, forwarded, props, props (+11 more)

### Community 20 - "FolderTree.vue"
Cohesion: 0.14
Nodes (10): props, style, blockers(), expanded, page, props, descendantIds(), folderDropBlockers() (+2 more)

### Community 21 - "bootstrap/app.php"
Cohesion: 0.10
Nodes (6): EnsureAdmin, HandleAppearance, IntendedRedirect, {closure#1}(), {closure#2}(), {closure#3}()

### Community 22 - "save"
Cohesion: 0.16
Nodes (15): vue-sonner@^2.0.0, vue-sonner, changeProperties(), dirty(), makeTemplate(), moveTo(), onBeforeUnload(), onHidden() (+7 more)

### Community 23 - ".sanitize"
Cohesion: 0.13
Nodes (15): {closure#2}(), NoteHtml, {closure#2}(), {closure#6}(), {closure#9}(), {closure#1}(), {closure#3}(), {closure#1}() (+7 more)

### Community 24 - "vue"
Cohesion: 0.05
Nodes (47): vue, props, props, props, props, props, props, props (+39 more)

### Community 25 - "types/index.ts"
Cohesion: 0.09
Nodes (10): className, Props, props, Props, Props, Props, { breadcrumbs = [] }, BreadcrumbItem (+2 more)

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
Cohesion: 0.07
Nodes (16): Props, props, uniqueErrors, { hasSetupData, clearTwoFactorAuthData }, Props, showSetupModal, isRecoveryCodesVisible, recoveryCodeSectionRef (+8 more)

### Community 33 - "dependencies"
Cohesion: 0.08
Nodes (25): dependencies, class-variance-authority@^0.7.1, clsx@^2.1.1, @fontsource/instrument-sans@^5.3.0, @fontsource-variable/bricolage-grotesque@^5.3.0, @inertiajs/vue3@^3.0.0, @laravel/passkeys@^0.2.0, @lucide/vue@^1.17.0 (+17 more)

### Community 34 - "NoteList.vue"
Cohesion: 0.18
Nodes (9): typeIcons, formatListDate(), formatLongDate(), long, short, startOfDay(), time, weekday (+1 more)

### Community 36 - "TransferTest.php"
Cohesion: 0.16
Nodes (14): {closure#10}(), {closure#11}(), {closure#13}(), {closure#14}(), {closure#15}(), {closure#16}(), {closure#3}(), {closure#4}() (+6 more)

### Community 37 - "VoiceWriteTest.php"
Cohesion: 0.32
Nodes (15): {closure#1}(), {closure#10}(), {closure#11}(), {closure#12}(), {closure#13}(), {closure#2}(), {closure#3}(), {closure#4}() (+7 more)

### Community 38 - "with"
Cohesion: 0.10
Nodes (20): runs-on, steps, jobs, ci, name, on, pull_request, push (+12 more)

### Community 39 - "PasswordResetTest"
Cohesion: 0.12
Nodes (3): PasswordResetTest, TwoFactorChallengeTest, VerificationNotificationTest

### Community 40 - "package.json"
Cohesion: 0.06
Nodes (45): @inertiajs/vite@^3.0.0, laravel-vite-plugin@^3.0.0, devDependencies, concurrently@^10.0.3, @laravel/vite-plugin-wayfinder@^0.1.3, @tailwindcss/vite@^4.1.11, @types/node@^22.13.5, @types/three@0.187.0 (+37 more)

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

### Community 46 - "User"
Cohesion: 0.13
Nodes (4): RemoteControl, {closure#2}(), {closure#3}(), User

### Community 47 - "ServerTasks"
Cohesion: 0.15
Nodes (3): SystemController, ServerTasks, {closure#1}()

### Community 48 - "@inertiajs/vue3"
Cohesion: 0.06
Nodes (18): Props, code, { copy, copied }, isOpen, modalConfig, pinInputContainerRef, Props, props (+10 more)

### Community 49 - "Database\Factories\UserFactory"
Cohesion: 0.09
Nodes (5): BoardFactory, FolderFactory, NoteFactory, {closure#2}(), UserFactory

### Community 50 - "SidebarProvider.vue"
Cohesion: 0.16
Nodes (14): emits, isMobile, open, openMobile, props, setOpen(), state, toggleSidebar() (+6 more)

### Community 51 - "ServerTasks"
Cohesion: 0.15
Nodes (4): AppServiceProvider, {closure#1}(), {closure#2}(), FortifyServiceProvider

### Community 53 - "NavUser.vue"
Cohesion: 0.08
Nodes (15): activeId, activePath, isAdmin, { isCurrentUrl, isCurrentOrParentUrl }, openPalette(), page, { setOpenMobile }, showFolderDialog (+7 more)

### Community 54 - "NoteProperties.vue"
Cohesion: 0.11
Nodes (17): addRef(), addValue(), drafts, emit, fields, icons, ids(), onDraftKey() (+9 more)

### Community 55 - "GalaxyScene"
Cohesion: 0.10
Nodes (6): ageGlow(), GalaxyLayout, Vec3, GalaxyScene, glowTexture(), ringTexture()

### Community 56 - "ExportNotes.php"
Cohesion: 0.13
Nodes (13): {closure#10}(), {closure#11}(), {closure#12}(), {closure#6}(), {closure#7}(), {closure#9}(), {closure#1}(), {closure#2}() (+5 more)

### Community 57 - "now"
Cohesion: 0.15
Nodes (5): {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), EmailVerificationTest

### Community 58 - "PerformVoiceAction.php"
Cohesion: 0.17
Nodes (3): {closure#4}(), {closure#8}(), {closure#1}()

### Community 59 - "ParagraphReorder.vue"
Cohesion: 0.13
Nodes (18): @tiptap/core@3.33.1, @tiptap/core, autoScroll(), changed, draggingKey, emit, { groups, gaps }, Item (+10 more)

### Community 61 - "System.vue"
Cohesion: 0.12
Nodes (8): busy, data, Payload, percent, props, savingRegistration, stateLabel, UpdateStatus

### Community 62 - "dragMove.ts"
Cohesion: 0.21
Nodes (13): attach(), cancelPress(), autoScroll(), begin(), DragElement, DragSource, findTarget(), finish() (+5 more)

### Community 63 - "Note"
Cohesion: 0.07
Nodes (13): {closure#2}(), {closure#1}(), {closure#10}(), {closure#4}(), {closure#8}(), {closure#2}(), {closure#3}(), Note (+5 more)

### Community 64 - "NoteTypes"
Cohesion: 0.12
Nodes (8): SaveFolder, {closure#3}(), NotesFormat, {closure#1}(), {closure#1}(), Calendar, NoteTypes, Regeln

### Community 65 - "Illuminate\Http\Request"
Cohesion: 0.09
Nodes (13): BoardList, NoteController, RemoteController, {closure#2}(), HandleInertiaRequests, {closure#1}(), {closure#10}(), {closure#2}() (+5 more)

### Community 66 - "NoteHtml.php"
Cohesion: 0.10
Nodes (10): CalendarController, Danach, Galaxie, Grundlagen, Komfort, Notizen mit Typ und Eigenschaften, Roadmap, Später (+2 more)

### Community 67 - "aliases"
Cohesion: 0.12
Nodes (15): aliases, components, composables, lib, ui, utils, iconLibrary, $schema (+7 more)

### Community 68 - "App\Models\Board"
Cohesion: 0.08
Nodes (7): {closure#2}(), {closure#3}(), {closure#4}(), {closure#2}(), {closure#1}(), BoardLink, BoardNote

### Community 69 - "Illuminate\Database\Schema\Blueprint"
Cohesion: 0.15
Nodes (9): {closure#1}(), {closure#2}(), {closure#1}(), {closure#3}(), {closure#5}(), {closure#6}(), {closure#1}(), {closure#2}() (+1 more)

### Community 70 - "TransferController.php"
Cohesion: 0.18
Nodes (3): ExportNotes, ImportNotes, TransferController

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
Cohesion: 0.14
Nodes (5): {closure#1}(), PasswordConfirmationTest, ExampleTest, ProfileUpdateTest, TestCase

### Community 81 - "Inertia\Response"
Cohesion: 0.12
Nodes (7): LoadHandbook, Controller, GalaxyController, HelpController, PaletteController, ProfileController, SecurityController

### Community 82 - "Welcome.vue"
Cohesion: 0.09
Nodes (16): Props, page, { title = '', description = '' }, DemoFolder, DemoNote, demoTree, features, openFolders (+8 more)

### Community 83 - "UserInfo.vue"
Cohesion: 0.11
Nodes (10): { getInitials }, Props, props, showAvatar, Props, getInitial(), getInitials(), useInitials() (+2 more)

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
Cohesion: 0.33
Nodes (7): {closure#1}(), {closure#2}(), {closure#4}(), {closure#5}(), {closure#6}(), {closure#7}(), instructionsFor()

### Community 89 - "LinkPreview"
Cohesion: 0.14
Nodes (8): {closure#1}(), LinkPreview, {closure#4}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), previewWith()

### Community 90 - "CommandPalette.vue"
Cohesion: 0.07
Nodes (19): active, choose(), commands, found, go(), Item, items, onKey() (+11 more)

### Community 91 - "Erste Schritte"
Cohesion: 0.29
Nodes (6): Als App auf den Home-Bildschirm, Anmelden, Die erste Notiz, Die Seitenleiste, Die Startseite, Erste Schritte

### Community 92 - "ConnectorTest.php"
Cohesion: 0.17
Nodes (5): {closure#1}(), {closure#3}(), {closure#5}(), {closure#9}(), connectedClient()

### Community 93 - "TypedNotesTest.php"
Cohesion: 0.10
Nodes (13): NotesServer, CreateFolder, CreateNote, DeleteFolder, DeleteNote, UpdateNote, WriteTool, {closure#1}() (+5 more)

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

### Community 103 - "PasskeyRegister.vue"
Cohesion: 0.19
Nodes (8): emit, name, { register, isLoading, error, isSupported }, showForm, Props, props, buttonVariants, ButtonVariants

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
Cohesion: 0.15
Nodes (12): fetchLinkPreview(), firstUrl(), LinkPreview, loneUrl(), addLinkPreview(), attachFiles(), chooseLink(), editor (+4 more)

### Community 109 - "CalendarTest.php"
Cohesion: 0.17
Nodes (4): {closure#1}(), calendarEvent(), {closure#1}(), {closure#5}()

### Community 110 - "App\Models\Folder"
Cohesion: 0.13
Nodes (4): {closure#1}(), {closure#3}(), {closure#5}(), {closure#9}()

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
Cohesion: 0.21
Nodes (6): {closure#1}(), {closure#5}(), {closure#6}(), {closure#8}(), {closure#9}(), person()

### Community 118 - "sendJson"
Cohesion: 0.22
Nodes (10): sendJson(), xsrfToken(), connect(), finishGesture(), onPointerDown(), onPointerUp(), openNote(), pinchStart() (+2 more)

### Community 121 - "0001_01_01_000000_create_users_table.php"
Cohesion: 0.33
Nodes (3): {closure#1}(), {closure#2}(), {closure#3}()

### Community 125 - "global.d.ts"
Cohesion: 0.11
Nodes (17): Auth, @inertiajs/core, InertiaConfig, vite/client, ImportMeta, ImportMetaEnv, vue, ComponentCustomProperties (+9 more)

### Community 129 - "CLAUDE.md – Notes"
Cohesion: 0.33
Nodes (5): Arbeitsweise, Befehle, CLAUDE.md – Notes, graphify, Stack

### Community 130 - "AttachmentTest.php"
Cohesion: 0.16
Nodes (9): {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), {closure#7}(), {closure#8}(), officeFile(), upload() (+1 more)

### Community 134 - "noteEditor.ts"
Cohesion: 0.11
Nodes (21): @tiptap/extensions@3.33.1, @tiptap/pm@3.33.1, @tiptap/starter-kit@3.33.1, @tiptap/vue-3@3.33.1, @tiptap/extensions, @tiptap/pm, @tiptap/starter-kit, @tiptap/vue-3 (+13 more)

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
Cohesion: 0.38
Nodes (4): props, props, alertVariants, AlertVariants

### Community 165 - "Illuminate\Http\RedirectResponse"
Cohesion: 0.07
Nodes (6): LinkPreviewController, ShareController, {closure#1}(), ConnectorController, ThemeController, Themes

### Community 166 - "2026_12_08_000001_add_galaxy_board.php"
Cohesion: 0.40
Nodes (3): {closure#1}(), {closure#2}(), up()

### Community 168 - "useCurrentUrl.ts"
Cohesion: 0.33
Nodes (8): currentUrlReactive, page, useCurrentUrl(), isCurrentOrParentUrl(), isCurrentUrl(), whenCurrentUrl(), UseCurrentUrlReturn, toUrl()

### Community 169 - "SheetContent.vue"
Cohesion: 0.22
Nodes (7): delegatedProps, emits, forwarded, props, SheetContentProps, delegatedProps, props

### Community 170 - "MarkdownNoteTest.php"
Cohesion: 0.19
Nodes (5): {closure#11}(), {closure#5}(), {closure#8}(), {closure#9}(), markdownNote()

### Community 171 - "0001_01_01_000002_create_jobs_table.php"
Cohesion: 0.33
Nodes (3): {closure#1}(), {closure#2}(), {closure#3}()

### Community 179 - "cleanTitle"
Cohesion: 0.22
Nodes (9): editorText(), cleanTitle(), firstLine(), extensions, headTitle, isBlank, stopCommands, tidyTitle() (+1 more)

### Community 180 - "dialog/index.ts"
Cohesion: 0.06
Nodes (23): emits, forwarded, props, props, delegatedProps, emits, forwarded, props (+15 more)

### Community 181 - "resources_js_routes_notes_index"
Cohesion: 0.25
Nodes (4): creating, HIDDEN_ON, page, visible

### Community 190 - "Note.php"
Cohesion: 0.13
Nodes (8): {closure#4}(), {closure#1}(), LinkNotes, {closure#1}(), {closure#1}(), {closure#2}(), {closure#1}(), {closure#3}()

## Knowledge Gaps
- **58 thin communities (<3 nodes) omitted from report** — run `graphify query` to explore isolated nodes.

## Suggested Questions
_Questions this graph is uniquely positioned to answer:_

- **Why does `Regeln` connect `NoteTypes` to `Folder`, `CLAUDE.md – Notes`, `ParseVoiceCommand`, `Board`, `noteEditor.ts`, `SystemTest.php`, `VoiceCommand.vue`, `Attachment`, `.sanitize`, `NotesKnowledge`, `galaxy/Index.vue`, `Illuminate\Http\RedirectResponse`, `User`, `ServerTasks`, `GalaxyScene`, `ParagraphReorder.vue`, `Note.php`, `Note`, `NoteHtml.php`, `TransferController.php`, `PerformVoiceAction`, `Inertia\Response`, `ClaudeFolderTest.php`, `TypedNotesTest.php`, `galaxyScene.ts`, `CalendarTest.php`?**
  _High betweenness centrality (0.418) - this node is a cross-community bridge._
- **Should `Folder` be split into smaller, more focused modules?**
  _Cohesion score 0.12310606060606061 - nodes in this community are weakly interconnected._
- **Why does `vue` connect `vue` to `reka-ui`, `button/index.ts`, `@lucide/vue`, `@vueuse/core`, `GalaxyView.vue`, `Edit.vue`, `EditorToolbar.vue`, `VoiceCommand.vue`, `@inertiajs/vue3`, `calendar/Index.vue`, `boards/Show.vue`, `FolderDialog.vue`, `SelectContent.vue`, `FolderTree.vue`, `types/index.ts`, `Sidebar.vue`, `FileBlockView.vue`, `notes/Index.vue`, `TwoFactorRecoveryCodes.vue`, `galaxy/Index.vue`, `dependencies`, `Alert.vue`, `package.json`, `InputOTPSlot.vue`, `SheetContent.vue`, `useCurrentUrl.ts`, `transfer/Index.vue`, `@inertiajs/vue3`, `SidebarProvider.vue`, `dialog/index.ts`, `NavUser.vue`, `NoteProperties.vue`, `resources_js_routes_notes_index`, `ParagraphReorder.vue`, `System.vue`, `dragMove.ts`, `AvatarFallback.vue`, `SidebarMenuSkeleton.vue`, `@inertiajs/vue3`, `TooltipContent.vue`, `Welcome.vue`, `UserInfo.vue`, `CommandPalette.vue`, `PasskeyRegister.vue`, `global.d.ts`?**
  _High betweenness centrality (0.229) - this node is a cross-community bridge._
- **Should `ParseVoiceCommand` be split into smaller, more focused modules?**
  _Cohesion score 0.10083256244218317 - nodes in this community are weakly interconnected._
- **Why does `onAppCommand()` connect `galaxy/Index.vue` to `NoteTypes`, `GalaxyView.vue`, `Edit.vue`, `VoiceCommand.vue`, `notes/Index.vue`?**
  _High betweenness centrality (0.150) - this node is a cross-community bridge._
- **Should `reka-ui` be split into smaller, more focused modules?**
  _Cohesion score 0.04716981132075472 - nodes in this community are weakly interconnected._
- **Should `Illuminate\Foundation\Http\FormRequest` be split into smaller, more focused modules?**
  _Cohesion score 0.06462585034013606 - nodes in this community are weakly interconnected._