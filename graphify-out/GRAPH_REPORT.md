# Graph Report - notes  (2026-12-02)

## Corpus Check
- 479 files · ~145,098 words
- Verdict: corpus is large enough that graph structure adds value.
- Unclassified: 31 file(s) not represented in the graph (top: (none) 17, .service 4, .conf 2)

## Summary
- 3364 nodes · 6940 edges · 202 communities (129 shown, 73 thin omitted)
- Extraction: 96% EXTRACTED · 4% INFERRED · 0% AMBIGUOUS · INFERRED: 290 edges (avg confidence: 0.88)
- Token cost: 0 input · 0 output

## Graph Freshness
- Built from commit: `913263b9`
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
- @vueuse/core
- GalaxyView.vue
- Edit.vue
- Illuminate\Contracts\JsonSchema\JsonSchema
- EditorToolbar.vue
- VoiceCommand.vue
- useAppearance.ts
- calendar/Index.vue
- boards/Show.vue
- Attachment
- FolderDialog.vue
- SelectContent.vue
- workspace/Index.vue
- bootstrap/app.php
- TwoFactorSetupModal.vue
- Regeln
- vue
- types/index.ts
- Sidebar.vue
- boardRouting.ts
- notes/Index.vue
- AlertError.vue
- NotesKnowledge
- dependencies
- Connector.vue
- @inertiajs/vue3
- VoiceWriteTest.php
- with
- PasswordResetTest
- package.json
- InputOTPSlot.vue
- Controller
- Notes auf den Server bringen
- compilerOptions
- performStep
- User
- ServerTasks
- global.d.ts
- Database\Factories\UserFactory
- SidebarProvider.vue
- ServerTasks
- RegistrationTest.php
- Inertia\Response
- NoteProperties.vue
- GalaxyScene
- Illuminate\Http\Request
- now
- save
- ParagraphReorder.vue
- CommandPalette.vue
- ParagraphReorder.vue
- Note
- Regeln
- UserMenuContent.vue
- ExportNotes.php
- aliases
- App\Models\Board
- Illuminate\Database\Schema\Blueprint
- App\Models\Note
- PerformVoiceAction
- transfer/Index.vue
- workspace.ts
- ImportNotes.php
- Sprachbefehle
- TooltipContent.vue
- Notizen schreiben
- Claude verbinden
- scripts
- TestCase
- remoteCommands.ts
- Regeln
- devDependencies
- Pinwände
- composer.json
- require-dev
- updates
- cleanTitle
- LinkPreview
- AppSidebar.vue
- Erste Schritte
- ConnectorTest.php
- TypedNotesTest.php
- require
- Galaxie
- Konto und Sicherheit
- Ordner
- Illuminate\Database\Migrations\Migration
- NotesServer.php
- UserInfo.vue
- WriteToolsTest.php
- galaxyScene.ts
- Heading.vue
- NotesServerTest.php
- Administration
- config
- scripts
- linkPreview.ts
- CalendarTest.php
- App\Http\Controllers\Notes\NoteController
- Roadmap
- install-server.sh
- psr-4
- laravel
- ClaudeFolderTest.php
- gridPath
- AvatarFallback.vue
- FolderTemplateTest.php
- 2026_11_30_000001_create_folders_and_notes_tables.php
- 2026_12_04_000002_create_oauth_access_tokens_table.php
- 2026_12_04_000004_create_oauth_clients_table.php
- MarkdownNoteTest.php
- NoteTypeTest.php
- sendJson
- DatabaseSeeder.php
- 2026_12_10_000001_add_claude_folder_to_users.php
- CLAUDE.md – Notes
- vite.config.ts
- pnpm-workspace.yaml
- AttachmentTest.php
- FileBlockView.vue
- Import & Export
- Verschieben und Ordnen
- Suchen
- SecurityTest.php
- galaxyLayout.ts
- LoadHandbook
- Kalender
- SheetContent.vue
- NoteRequest
- 2026_12_08_000001_add_galaxy_board.php
- HandleInertiaRequests.php
- Database\Factories\UserFactory
- App\Mcp\Tools\ListNotes
- TransferTest.php
- 0001_01_01_000002_create_jobs_table.php
- GalaxyTest.php
- 2026_12_04_000003_create_oauth_refresh_tokens_table.php
- 2025_08_14_170933_add_two_factor_columns_to_users_table.php
- 2026_12_11_000001_add_markdown_to_notes.php
- 2026_12_04_000001_create_oauth_auth_codes_table.php
- 2026_12_04_000005_create_oauth_device_codes_table.php
- 2026_12_12_000001_add_type_to_notes.php
- WriteTool
- dialog/index.ts
- Illuminate\Database\Migrations\Migration
- SidebarMenuSkeleton.vue
- 2026_12_09_000001_add_template_to_folders.php
- 2026_12_13_000001_add_inbox_folder_to_users.php
- 2026_12_03_000001_create_boards_tables.php
- 2026_12_01_000001_add_custom_title_to_notes_table.php
- 2026_12_16_000001_allow_half_galaxy_speed.php
- Übersicht
- addTile
- 2026_11_27_000001_add_is_admin_to_users_table.php
- 2026_12_15_000001_add_pinned_to_folders.php
- 2026_12_15_000002_add_galaxy_speed_to_users.php
- .render
- 0001_01_01_000000_create_users_table.php
- PasswordResetTest
- 2026_12_05_000001_add_theme_to_users_table.php
- .titleFrom
- @tiptap/extensions

## God Nodes (most connected - your core abstractions)
1. `vue` - 148 edges
2. `User` - 117 edges
3. `cn()` - 94 edges
4. `reka-ui` - 78 edges
5. `Regeln` - 74 edges
6. `@inertiajs/vue3` - 63 edges
7. `Folder` - 60 edges
8. `Note` - 60 edges
9. `@lucide/vue` - 60 edges
10. `@vueuse/core` - 46 edges

## Surprising Connections (you probably didn't know these)
- `Komfort` --references--> `NoteHtml`  [INFERRED]
  ROADMAP.md → app/Support/NoteHtml.php
- `Später` --references--> `ServerTasks`  [INFERRED]
  ROADMAP.md → app/System/ServerTasks.php
- `Regeln` --references--> `StoreAttachment`  [INFERRED]
  CLAUDE.md → app/Actions/Notes/StoreAttachment.php
- `Regeln` --references--> `AttachmentController`  [INFERRED]
  CLAUDE.md → app/Http/Controllers/Notes/AttachmentController.php
- `Regeln` --references--> `SaveFolder`  [INFERRED]
  CLAUDE.md → app/Actions/Folders/SaveFolder.php

## Import Cycles
- 2-file cycle: `resources/js/components/ui/badge/Badge.vue -> resources/js/components/ui/badge/index.ts -> resources/js/components/ui/badge/Badge.vue`
- 2-file cycle: `resources/js/components/ui/alert/Alert.vue -> resources/js/components/ui/alert/index.ts -> resources/js/components/ui/alert/Alert.vue`
- 2-file cycle: `resources/js/components/ui/button/Button.vue -> resources/js/components/ui/button/index.ts -> resources/js/components/ui/button/Button.vue`
- 3-file cycle: `resources/js/components/ui/sidebar/SidebarMenuButton.vue -> resources/js/components/ui/sidebar/SidebarMenuButtonChild.vue -> resources/js/components/ui/sidebar/index.ts -> resources/js/components/ui/sidebar/SidebarMenuButton.vue`

## Communities (202 total, 73 thin omitted)

### Community 0 - "Folder"
Cohesion: 0.13
Nodes (8): {closure#1}(), SaveFolder, {closure#1}(), WrapInNewFolder, FolderController, {closure#2}(), Folder, FolderPolicy

### Community 1 - "ParseVoiceCommand"
Cohesion: 0.10
Nodes (6): {closure#1}(), {closure#2}(), {closure#5}(), {closure#6}(), {closure#7}(), ParseVoiceCommand

### Community 2 - "Board"
Cohesion: 0.16
Nodes (8): {closure#8}(), {closure#1}(), {closure#1}(), {closure#1}(), {closure#1}(), Board, BoardPolicy, {closure#26}()

### Community 3 - "reka-ui"
Cohesion: 0.05
Nodes (37): reka-ui, emits, forwarded, props, props, props, emits, forwarded (+29 more)

### Community 4 - "Illuminate\Foundation\Http\FormRequest"
Cohesion: 0.07
Nodes (9): ResetUserPassword, PasswordValidationRules, ProfileValidationRules, FolderRequest, WrapFolderRequest, PasswordUpdateRequest, ProfileDeleteRequest, ProfileUpdateRequest (+1 more)

### Community 5 - "button/index.ts"
Cohesion: 0.05
Nodes (25): @laravel/passkeys@^0.2.0, @laravel/passkeys, emit, name, { register, isLoading, error, isSupported }, showForm, Props, props (+17 more)

### Community 6 - "@lucide/vue"
Cohesion: 0.07
Nodes (21): @lucide/vue, delegatedProps, emits, forwarded, props, delegatedProps, emits, forwarded (+13 more)

### Community 8 - "@vueuse/core"
Cohesion: 0.05
Nodes (33): @vueuse/core, emits, modelValue, props, delegatedProps, props, navigationMenuTriggerStyle, delegatedProps (+25 more)

### Community 9 - "GalaxyView.vue"
Cohesion: 0.04
Nodes (50): autoRotate, bornAfter(), card, choose(), collapsed, container, dayLabel(), expandTo() (+42 more)

### Community 10 - "Edit.vue"
Cohesion: 0.04
Nodes (33): boardHref, body, confirmDelete, deleting, exportFormats, fileInput, folder, folderColor (+25 more)

### Community 11 - "Illuminate\Contracts\JsonSchema\JsonSchema"
Cohesion: 0.13
Nodes (7): {closure#2}(), ClaudeContext, CreateFolder, DeleteFolder, DeleteNote, ShowInApp, UpdateFolder

### Community 12 - "EditorToolbar.vue"
Cohesion: 0.08
Nodes (27): checklist, copySelection(), cursorPlaced, dictating, emit, formatButtons, formatOpen, insertDictated() (+19 more)

### Community 13 - "VoiceCommand.vue"
Cohesion: 0.08
Nodes (31): busy, canListen, Choice, choices, close(), expanded, flash, focusInput() (+23 more)

### Community 14 - "useAppearance.ts"
Cohesion: 0.10
Nodes (26): { appearance, updateAppearance }, tabs, appearance, getStoredAppearance(), handleSystemThemeChange(), initializeTheme(), LIGHT_ONLY_THEMES, mediaQuery() (+18 more)

### Community 15 - "calendar/Index.vue"
Cohesion: 0.11
Nodes (19): Birthday, byDay, CalendarEvent, creating, days, go(), isoDate(), monthDate (+11 more)

### Community 16 - "boards/Show.vue"
Cohesion: 0.07
Nodes (33): backHref, BoardLink, bringToFront(), byId, Card, cards, clampScale(), computeRoutes() (+25 more)

### Community 17 - "Attachment"
Cohesion: 0.08
Nodes (6): StoreAttachment, AttachmentController, Attachment, {closure#1}(), AttachmentPolicy, FilePreview

### Community 18 - "FolderDialog.vue"
Cohesion: 0.07
Nodes (29): formAction, open, props, emit, open, passwordInput, color, customColor (+21 more)

### Community 19 - "SelectContent.vue"
Cohesion: 0.06
Nodes (19): emits, forwarded, props, delegatedProps, emits, forwarded, props, props (+11 more)

### Community 20 - "workspace/Index.vue"
Cohesion: 0.12
Nodes (16): placeTile(), cancelDrag(), cells, choices, clamp(), Drag, drag, endDrag() (+8 more)

### Community 21 - "bootstrap/app.php"
Cohesion: 0.10
Nodes (7): EnsureAdmin, HandleAppearance, IntendedRedirect, {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}()

### Community 22 - "TwoFactorSetupModal.vue"
Cohesion: 0.09
Nodes (13): code, { copy, copied }, isOpen, modalConfig, pinInputContainerRef, Props, props, { qrCodeSvg, manualSetupKey, clearSetupData, fetchSetupData, errors } (+5 more)

### Community 23 - "Regeln"
Cohesion: 0.13
Nodes (15): {closure#2}(), NoteHtml, {closure#2}(), {closure#6}(), {closure#1}(), {closure#3}(), {closure#6}(), {closure#1}() (+7 more)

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
Nodes (36): typeIcons, creating, HIDDEN_ON, page, visible, attach(), autoScroll(), begin() (+28 more)

### Community 30 - "AlertError.vue"
Cohesion: 0.13
Nodes (11): class-variance-authority, Props, props, uniqueErrors, props, alertVariants, AlertVariants, delegatedProps (+3 more)

### Community 33 - "dependencies"
Cohesion: 0.08
Nodes (25): dependencies, class-variance-authority@^0.7.1, clsx@^2.1.1, @fontsource/instrument-sans@^5.3.0, @fontsource-variable/bricolage-grotesque@^5.3.0, @inertiajs/vue3@^3.0.0, @lucide/vue@^1.17.0, reka-ui@^2.9.8 (+17 more)

### Community 34 - "Connector.vue"
Cohesion: 0.11
Nodes (15): copyText(), formatListDate(), formatLongDate(), long, short, startOfDay(), time, weekday (+7 more)

### Community 36 - "@inertiajs/vue3"
Cohesion: 0.05
Nodes (31): @inertiajs/vue3, Props, { hasSetupData, clearTwoFactorAuthData }, Props, showSetupModal, isRecoveryCodesVisible, recoveryCodeSectionRef, { recoveryCodesList, fetchRecoveryCodes, errors } (+23 more)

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
Cohesion: 0.10
Nodes (16): vue-input-otp@^0.3.2, vue-input-otp, delegatedProps, emits, forwarded, props, delegatedProps, forwarded (+8 more)

### Community 42 - "Controller"
Cohesion: 0.07
Nodes (6): BoardController, Controller, ProfileController, SecurityController, ThemeController, BoardRequest

### Community 43 - "Notes auf den Server bringen"
Cohesion: 0.11
Nodes (17): 1. DNS, 2. Installationsskript auf den Server kopieren und starten, 3. Konto anlegen, Claude-Connector, Einmalig: Installation, Mikrofon für Sprachbefehle, Notes auf den Server bringen, PHP nach dem Update neu laden (einmalig nachziehen) (+9 more)

### Community 44 - "compilerOptions"
Cohesion: 0.10
Nodes (20): compilerOptions, allowJs, esModuleInterop, forceConsistentCasingInFileNames, isolatedModules, jsx, jsxImportSource, lib (+12 more)

### Community 45 - "performStep"
Cohesion: 0.23
Nodes (17): cancel(), choose(), collapse(), confirmPending(), done(), failed(), performStep(), pickChoice() (+9 more)

### Community 46 - "User"
Cohesion: 0.09
Nodes (7): RemoteControl, {closure#1}(), {closure#2}(), {closure#3}(), User, {closure#5}(), {closure#1}()

### Community 47 - "ServerTasks"
Cohesion: 0.08
Nodes (11): CreateNewUser, SystemController, {closure#1}(), {closure#2}(), {closure#5}(), ServerTasks, {closure#1}(), {closure#5}() (+3 more)

### Community 48 - "global.d.ts"
Cohesion: 0.12
Nodes (17): @inertiajs/core, InertiaConfig, vite/client, ImportMeta, ImportMetaEnv, vue, ComponentCustomProperties, GlobalDirectives (+9 more)

### Community 49 - "Database\Factories\UserFactory"
Cohesion: 0.12
Nodes (3): BoardFactory, FolderFactory, NoteFactory

### Community 50 - "SidebarProvider.vue"
Cohesion: 0.14
Nodes (17): openPalette(), stop, emits, isMobile, open, openMobile, props, setOpen() (+9 more)

### Community 53 - "Inertia\Response"
Cohesion: 0.11
Nodes (6): {closure#2}(), {closure#3}(), LinkPreviewController, ShareController, {closure#1}(), ConnectorController

### Community 54 - "NoteProperties.vue"
Cohesion: 0.11
Nodes (17): addRef(), addValue(), drafts, emit, fields, icons, ids(), onDraftKey() (+9 more)

### Community 56 - "Illuminate\Http\Request"
Cohesion: 0.10
Nodes (14): BoardList, NoteController, {closure#2}(), {closure#3}(), {closure#4}(), PaletteController, RemoteController, {closure#1}() (+6 more)

### Community 57 - "now"
Cohesion: 0.18
Nodes (5): {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), EmailVerificationTest

### Community 58 - "save"
Cohesion: 0.14
Nodes (17): vue-sonner@^2.0.0, vue-sonner, applyType(), changeProperties(), chooseType(), dirty(), makeTemplate(), moveTo() (+9 more)

### Community 59 - "ParagraphReorder.vue"
Cohesion: 0.15
Nodes (16): @tiptap/core@3.33.1, @tiptap/core, Checklist, FileBlock, isBlankNode(), joinParagraphs(), noteExtensions(), NoteLink (+8 more)

### Community 61 - "CommandPalette.vue"
Cohesion: 0.07
Nodes (23): active, choose(), commands, found, go(), Item, items, onGlobalKey() (+15 more)

### Community 62 - "ParagraphReorder.vue"
Cohesion: 0.14
Nodes (16): autoScroll(), changed, draggingKey, emit, { groups, gaps }, Item, items, list (+8 more)

### Community 63 - "Note"
Cohesion: 0.09
Nodes (8): {closure#2}(), {closure#1}(), {closure#4}(), {closure#2}(), {closure#3}(), Note, NotePolicy, NoteLinks

### Community 64 - "Regeln"
Cohesion: 0.26
Nodes (3): {closure#3}(), {closure#1}(), NoteTypes

### Community 65 - "UserMenuContent.vue"
Cohesion: 0.09
Nodes (8): Props, Props, Props, props, Auth, Passkey, TwoFactorConfigContent, User

### Community 66 - "ExportNotes.php"
Cohesion: 0.13
Nodes (13): {closure#10}(), {closure#11}(), {closure#12}(), {closure#6}(), {closure#7}(), {closure#9}(), {closure#1}(), {closure#2}() (+5 more)

### Community 67 - "aliases"
Cohesion: 0.12
Nodes (15): aliases, components, composables, lib, ui, utils, iconLibrary, $schema (+7 more)

### Community 68 - "App\Models\Board"
Cohesion: 0.09
Nodes (5): {closure#1}(), {closure#2}(), BoardLink, BoardNote, RemoteCommand

### Community 69 - "Illuminate\Database\Schema\Blueprint"
Cohesion: 0.15
Nodes (9): {closure#1}(), {closure#2}(), {closure#1}(), {closure#3}(), {closure#5}(), {closure#6}(), {closure#1}(), {closure#2}() (+1 more)

### Community 70 - "App\Models\Note"
Cohesion: 0.09
Nodes (6): ExportNotes, CalendarController, TransferController, {closure#1}(), {closure#3}(), Notizen mit Typ und Eigenschaften

### Community 71 - "PerformVoiceAction"
Cohesion: 0.19
Nodes (4): DeleteFolder, {closure#4}(), {closure#8}(), PerformVoiceAction

### Community 72 - "transfer/Index.vue"
Cohesion: 0.12
Nodes (14): blockers(), options, buildFolderTree(), descendantIds(), flattenFolderTree(), folderDropBlockers(), FolderNode, subfolderBlockers() (+6 more)

### Community 73 - "workspace.ts"
Cohesion: 0.16
Nodes (19): appPath(), fits(), freeCell(), GRID, inGrid(), interceptBesideClicks(), isWorkspacePage(), load() (+11 more)

### Community 75 - "Sprachbefehle"
Cohesion: 0.17
Nodes (11): Anlegen, schreiben und ändern, Auch über Claude, Datenschutz, Diktieren in einer Notiz, Gut zu wissen, Mehrere Befehle in einem Satz, Nur in der Galaxie, So geht's (+3 more)

### Community 76 - "TooltipContent.vue"
Cohesion: 0.14
Nodes (9): emits, forwarded, props, delegatedProps, emits, forwarded, props, props (+1 more)

### Community 77 - "Notizen schreiben"
Cohesion: 0.11
Nodes (18): Absätze umsortieren, Als Markdown interpretieren, Anheften, Automatisches Speichern, Checklisten, Formatieren, Fotos und Dateien, Links mit Vorschau (+10 more)

### Community 78 - "Claude verbinden"
Cohesion: 0.15
Nodes (12): Claude verbinden, Dateien in Notizen legen lassen, Der Claude-Ordner – was Claude immer wissen soll, Die Werkzeuge im Überblick, Einrichten, In der offenen App zeigen, Notizen verbinden lassen, Personen und Termine (+4 more)

### Community 79 - "scripts"
Cohesion: 0.15
Nodes (13): scripts, ci:check, dev, lint, lint:check, post-autoload-dump, post-create-project-cmd, post-root-package-install (+5 more)

### Community 80 - "TestCase"
Cohesion: 0.10
Nodes (5): AuthenticationTest, PasswordConfirmationTest, ExampleTest, ProfileUpdateTest, TestCase

### Community 81 - "remoteCommands.ts"
Cohesion: 0.15
Nodes (8): AppCommand, Handler, handlers, provideViewContext(), startRemotePolling(), poll(), ViewContext, waiting

### Community 82 - "Regeln"
Cohesion: 0.13
Nodes (8): NotesFormat, Themes, Regeln, ageGlow(), GalaxyLayout, seeded(), glowTexture(), nebulaTexture()

### Community 83 - "devDependencies"
Cohesion: 0.15
Nodes (13): devDependencies, concurrently@^10.0.3, @types/node@^22.13.5, @types/three@0.187.0, typescript@^5.2.2, vite@npm:@voidzero-dev/vite-plus-core@1.4.0, vue-tsc@^3.3.13, concurrently (+5 more)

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

### Community 88 - "cleanTitle"
Cohesion: 0.22
Nodes (9): editorText(), cleanTitle(), firstLine(), extensions, headTitle, isBlank, stopCommands, tidyTitle() (+1 more)

### Community 89 - "LinkPreview"
Cohesion: 0.10
Nodes (12): {closure#1}(), LinkPreview, attacher(), {closure#3}(), {closure#4}(), {closure#5}(), {closure#6}(), {closure#2}() (+4 more)

### Community 90 - "AppSidebar.vue"
Cohesion: 0.05
Nodes (25): activeFolderId, activeNoteId, isAdmin, { isCurrentUrl, isCurrentOrParentUrl }, page, pinned, pinnedOpen, { setOpenMobile } (+17 more)

### Community 91 - "Erste Schritte"
Cohesion: 0.29
Nodes (6): Als App auf den Home-Bildschirm, Anmelden, Die erste Notiz, Die Seitenleiste, Die Startseite, Erste Schritte

### Community 92 - "ConnectorTest.php"
Cohesion: 0.19
Nodes (4): {closure#1}(), {closure#3}(), {closure#5}(), connectedClient()

### Community 93 - "TypedNotesTest.php"
Cohesion: 0.27
Nodes (7): UpdateNote, {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), typedWriter()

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
Cohesion: 0.22
Nodes (8): Anheften, Anlegen, Löschen, Name und Farbe, Ordner, Unterordner, Vorlage für neue Notizen, Zählung

### Community 99 - "NotesServer.php"
Cohesion: 0.13
Nodes (4): NotesServer, {closure#1}(), ListEvents, Calendar

### Community 100 - "UserInfo.vue"
Cohesion: 0.19
Nodes (8): { getInitials }, Props, props, showAvatar, getInitial(), getInitials(), useInitials(), UseInitialsReturn

### Community 101 - "WriteToolsTest.php"
Cohesion: 0.26
Nodes (8): {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), {closure#6}(), {closure#7}(), writer()

### Community 102 - "galaxyScene.ts"
Cohesion: 0.18
Nodes (9): CORE_HOLE, BOARD_STRING, DiscStar, GALAXY_STRING, NEBULA_LOOKS, nebulaCache, Pick, ringTexture() (+1 more)

### Community 103 - "Heading.vue"
Cohesion: 0.21
Nodes (8): Props, Chapter, props, query, results, snippet(), terms, ChapterLink

### Community 104 - "NotesServerTest.php"
Cohesion: 0.10
Nodes (11): GetBoard, GetNote, ListBoards, SearchNotes, audiNotes(), {closure#1}(), {closure#2}(), {closure#3}() (+3 more)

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

### Community 110 - "App\Http\Controllers\Notes\NoteController"
Cohesion: 0.07
Nodes (7): {closure#1}(), {closure#3}(), GalaxyController, {closure#10}(), {closure#5}(), {closure#8}(), {closure#9}()

### Community 111 - "Roadmap"
Cohesion: 0.18
Nodes (10): Bedienung, Danach, Galaxie, Grundlagen, Komfort, Roadmap, Später, Verknüpfen (+2 more)

### Community 112 - "install-server.sh"
Cohesion: 0.60
Nodes (5): as_app(), die(), say(), install-server.sh script, warn()

### Community 113 - "psr-4"
Cohesion: 0.40
Nodes (5): autoload, psr-4, App\\, Database\\Factories\\, Database\\Seeders\\

### Community 114 - "laravel"
Cohesion: 0.40
Nodes (5): extra, laravel, post-create-project, dont-discover, installer

### Community 116 - "ClaudeFolderTest.php"
Cohesion: 0.26
Nodes (8): {closure#1}(), {closure#2}(), {closure#4}(), {closure#5}(), {closure#6}(), {closure#7}(), instructionsFor(), {closure#9}()

### Community 118 - "AvatarFallback.vue"
Cohesion: 0.25
Nodes (4): props, delegatedProps, props, props

### Community 124 - "MarkdownNoteTest.php"
Cohesion: 0.11
Nodes (6): CreateNote, {closure#11}(), {closure#5}(), {closure#8}(), {closure#9}(), markdownNote()

### Community 125 - "NoteTypeTest.php"
Cohesion: 0.24
Nodes (5): {closure#5}(), {closure#6}(), {closure#8}(), {closure#9}(), person()

### Community 126 - "sendJson"
Cohesion: 0.20
Nodes (11): nextSpeed(), sendJson(), xsrfToken(), connect(), finishGesture(), onPointerDown(), onPointerUp(), openNote() (+3 more)

### Community 129 - "CLAUDE.md – Notes"
Cohesion: 0.33
Nodes (5): Arbeitsweise, Befehle, CLAUDE.md – Notes, graphify, Stack

### Community 130 - "vite.config.ts"
Cohesion: 0.15
Nodes (12): @inertiajs/vite@^3.0.0, laravel-vite-plugin@^3.0.0, @laravel/vite-plugin-wayfinder@^0.1.3, @tailwindcss/vite@^4.1.11, vite-plus@1.4.0, @vitejs/plugin-vue@^6.0.0, @inertiajs/vite, laravel-vite-plugin (+4 more)

### Community 134 - "AttachmentTest.php"
Cohesion: 0.35
Nodes (8): {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), {closure#7}(), {closure#8}(), officeFile(), upload()

### Community 155 - "FileBlockView.vue"
Cohesion: 0.14
Nodes (13): @tiptap/vue-3@3.33.1, @tiptap/vue-3, editable, failed, info, name, props, wide (+5 more)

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
Cohesion: 0.19
Nodes (5): {closure#1}(), {closure#1}(), {closure#1}(), {closure#2}(), SecurityTest

### Community 160 - "galaxyLayout.ts"
Cohesion: 0.13
Nodes (17): advance(), buildLayout(), cloudRadius(), FolderNode, G_NOTES, GalaxyFolder, GalaxyNote, kepler() (+9 more)

### Community 162 - "Kalender"
Cohesion: 0.33
Nodes (5): Geburtstage, Kalender, Monat und Tag, Per Sprache oder über Claude, Termin anlegen

### Community 163 - "SheetContent.vue"
Cohesion: 0.22
Nodes (7): delegatedProps, emits, forwarded, props, SheetContentProps, delegatedProps, props

### Community 166 - "2026_12_08_000001_add_galaxy_board.php"
Cohesion: 0.40
Nodes (3): {closure#1}(), {closure#2}(), up()

### Community 167 - "HandleInertiaRequests.php"
Cohesion: 0.22
Nodes (4): {closure#2}(), {closure#4}(), {closure#5}(), HandleInertiaRequests

### Community 169 - "App\Mcp\Tools\ListNotes"
Cohesion: 0.25
Nodes (4): {closure#4}(), {closure#1}(), ListNotes, {closure#2}()

### Community 170 - "TransferTest.php"
Cohesion: 0.13
Nodes (16): LinkNotes, {closure#1}(), {closure#10}(), {closure#11}(), {closure#13}(), {closure#14}(), {closure#15}(), {closure#16}() (+8 more)

### Community 171 - "0001_01_01_000002_create_jobs_table.php"
Cohesion: 0.33
Nodes (3): {closure#1}(), {closure#2}(), {closure#3}()

### Community 180 - "dialog/index.ts"
Cohesion: 0.06
Nodes (23): emits, forwarded, props, props, delegatedProps, emits, forwarded, props (+15 more)

### Community 182 - "SidebarMenuSkeleton.vue"
Cohesion: 0.25
Nodes (4): props, width, props, SkeletonProps

### Community 185 - "2026_12_03_000001_create_boards_tables.php"
Cohesion: 0.33
Nodes (3): {closure#1}(), {closure#2}(), {closure#3}()

### Community 189 - "Übersicht"
Cohesion: 0.50
Nodes (3): Anordnen, Felder füllen, Übersicht

### Community 190 - "addTile"
Cohesion: 0.29
Nodes (7): addTile(), newKey(), updateTile(), add(), frameKey(), onCommand(), onMessage()

### Community 197 - "0001_01_01_000000_create_users_table.php"
Cohesion: 0.33
Nodes (3): {closure#1}(), {closure#2}(), {closure#3}()

## Knowledge Gaps
- **73 thin communities (<3 nodes) omitted from report** — run `graphify query` to explore isolated nodes.

## Suggested Questions
_Questions this graph is uniquely positioned to answer:_

- **Why does `Regeln` connect `Regeln` to `Folder`, `CLAUDE.md – Notes`, `ParseVoiceCommand`, `Board`, `Attachment`, `Regeln`, `NotesKnowledge`, `galaxyLayout.ts`, `Controller`, `TransferTest.php`, `performStep`, `User`, `ServerTasks`, `WriteTool`, `Inertia\Response`, `GalaxyScene`, `Illuminate\Http\Request`, `ParagraphReorder.vue`, `Note`, `Regeln`, `.render`, `App\Models\Note`, `PerformVoiceAction`, `workspace.ts`, `remoteCommands.ts`, `LinkPreview`, `NotesServer.php`, `App\Http\Controllers\Notes\NoteController`, `ClaudeFolderTest.php`?**
  _High betweenness centrality (0.434) - this node is a cross-community bridge._
- **Should `Folder` be split into smaller, more focused modules?**
  _Cohesion score 0.13333333333333333 - nodes in this community are weakly interconnected._
- **Why does `vue` connect `vue` to `reka-ui`, `button/index.ts`, `@lucide/vue`, `@vueuse/core`, `GalaxyView.vue`, `Edit.vue`, `EditorToolbar.vue`, `VoiceCommand.vue`, `useAppearance.ts`, `calendar/Index.vue`, `boards/Show.vue`, `FolderDialog.vue`, `SelectContent.vue`, `workspace/Index.vue`, `TwoFactorSetupModal.vue`, `types/index.ts`, `Sidebar.vue`, `FileBlockView.vue`, `notes/Index.vue`, `AlertError.vue`, `galaxyLayout.ts`, `dependencies`, `Connector.vue`, `SheetContent.vue`, `@inertiajs/vue3`, `package.json`, `InputOTPSlot.vue`, `global.d.ts`, `SidebarProvider.vue`, `dialog/index.ts`, `NoteProperties.vue`, `SidebarMenuSkeleton.vue`, `CommandPalette.vue`, `ParagraphReorder.vue`, `transfer/Index.vue`, `workspace.ts`, `TooltipContent.vue`, `AppSidebar.vue`, `UserInfo.vue`, `Heading.vue`, `AvatarFallback.vue`?**
  _High betweenness centrality (0.213) - this node is a cross-community bridge._
- **Should `ParseVoiceCommand` be split into smaller, more focused modules?**
  _Cohesion score 0.09840425531914894 - nodes in this community are weakly interconnected._
- **Why does `onAppCommand()` connect `galaxyLayout.ts` to `GalaxyView.vue`, `Edit.vue`, `remoteCommands.ts`, `Regeln`, `workspace/Index.vue`, `notes/Index.vue`?**
  _High betweenness centrality (0.123) - this node is a cross-community bridge._
- **Should `reka-ui` be split into smaller, more focused modules?**
  _Cohesion score 0.04716981132075472 - nodes in this community are weakly interconnected._
- **Should `Illuminate\Foundation\Http\FormRequest` be split into smaller, more focused modules?**
  _Cohesion score 0.06763285024154589 - nodes in this community are weakly interconnected._