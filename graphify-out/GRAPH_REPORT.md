# Graph Report - notes  (2026-12-02)

## Corpus Check
- 476 files · ~143,650 words
- Verdict: corpus is large enough that graph structure adds value.
- Unclassified: 31 file(s) not represented in the graph (top: (none) 17, .service 4, .conf 2)

## Summary
- 3339 nodes · 6858 edges · 195 communities (128 shown, 67 thin omitted)
- Extraction: 96% EXTRACTED · 4% INFERRED · 0% AMBIGUOUS · INFERRED: 285 edges (avg confidence: 0.88)
- Token cost: 0 input · 0 output

## Graph Freshness
- Built from commit: `e7d3ff54`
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
- lib/utils.ts
- NotesKnowledge
- dependencies
- Connector.vue
- TwoFactorRecoveryCodes.vue
- VoiceWriteTest.php
- with
- PasswordResetTest
- package.json
- InputOTPSlot.vue
- Inertia\Response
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
- AppSidebar.vue
- NoteProperties.vue
- GalaxyScene
- Illuminate\Http\RedirectResponse
- now
- workspace.ts
- ParagraphReorder.vue
- App\Mcp\Tools\ShowInApp
- CommandPalette.vue
- dragMove.ts
- Note
- Regeln
- noteEditor.ts
- Illuminate\Support\Str
- aliases
- App\Models\Board
- Illuminate\Database\Schema\Blueprint
- TransferController.php
- PerformVoiceAction
- transfer/Index.vue
- System.vue
- HandleInertiaRequests.php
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
- PasskeyRegister.vue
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
- ProfileUpdateTest
- Appearance.vue
- WriteToolsTest.php
- galaxyScene.ts
- Security.vue
- NotesServerTest.php
- Administration
- config
- scripts
- linkPreview.ts
- CalendarTest.php
- App\Models\Folder
- Roadmap
- install-server.sh
- psr-4
- laravel
- 0001_01_01_000001_create_cache_table.php
- settings.php
- AvatarFallback.vue
- FolderTemplateTest.php
- 2026_11_30_000001_create_folders_and_notes_tables.php
- AuthenticationTest
- 2026_12_04_000002_create_oauth_access_tokens_table.php
- 2026_12_04_000004_create_oauth_clients_table.php
- MarkdownNoteTest.php
- NoteTypeTest.php
- speech.ts
- DatabaseSeeder.php
- 2026_12_10_000001_add_claude_folder_to_users.php
- CLAUDE.md – Notes
- package.json
- pnpm-workspace.yaml
- PasswordResetTest.php
- UserMenuContent.vue
- FileBlockView.vue
- Import & Export
- Verschieben und Ordnen
- Suchen
- Laravel\Fortify\Features
- galaxyLayout.ts
- Kalender
- SheetContent.vue
- NoteRequest
- 2026_12_08_000001_add_galaxy_board.php
- addTile
- Database\Factories\UserFactory
- SecurityTest
- .handle
- 0001_01_01_000002_create_jobs_table.php
- GalaxyTest.php
- 2026_12_04_000003_create_oauth_refresh_tokens_table.php
- 2025_08_14_170933_add_two_factor_columns_to_users_table.php
- 2026_12_11_000001_add_markdown_to_notes.php
- Illuminate\Support\Facades\Schema
- 2026_12_04_000005_create_oauth_device_codes_table.php
- 2026_12_12_000001_add_type_to_notes.php
- Input.vue
- dialog/index.ts
- SidebarMenuSkeleton.vue
- 2026_12_06_000001_add_claude_permissions_and_remote_commands.php
- 2026_12_09_000001_add_template_to_folders.php
- 2026_12_13_000001_add_inbox_folder_to_users.php
- 2026_12_03_000001_create_boards_tables.php
- 2026_12_01_000001_add_custom_title_to_notes_table.php
- 2026_12_16_000001_allow_half_galaxy_speed.php
- Übersicht
- button/index.ts
- 2026_11_27_000001_add_is_admin_to_users_table.php
- 2026_12_15_000001_add_pinned_to_folders.php
- 2026_12_15_000002_add_galaxy_speed_to_users.php

## God Nodes (most connected - your core abstractions)
1. `vue` - 148 edges
2. `User` - 118 edges
3. `cn()` - 94 edges
4. `reka-ui` - 78 edges
5. `Regeln` - 73 edges
6. `@inertiajs/vue3` - 63 edges
7. `Note` - 62 edges
8. `Folder` - 60 edges
9. `@lucide/vue` - 60 edges
10. `@vueuse/core` - 46 edges

## Surprising Connections (you probably didn't know these)
- `Komfort` --references--> `NoteHtml`  [INFERRED]
  ROADMAP.md → app/Support/NoteHtml.php
- `Später` --references--> `ServerTasks`  [INFERRED]
  ROADMAP.md → app/System/ServerTasks.php
- `Regeln` --references--> `glowTexture()`  [INFERRED]
  CLAUDE.md → resources/js/lib/galaxyScene.ts
- `Regeln` --references--> `nebulaTexture()`  [INFERRED]
  CLAUDE.md → resources/js/lib/galaxyScene.ts
- `Notizen mit Typ und Eigenschaften` --references--> `CalendarController`  [INFERRED]
  ROADMAP.md → app/Http/Controllers/CalendarController.php

## Import Cycles
- 2-file cycle: `resources/js/components/ui/badge/Badge.vue -> resources/js/components/ui/badge/index.ts -> resources/js/components/ui/badge/Badge.vue`
- 2-file cycle: `resources/js/components/ui/alert/Alert.vue -> resources/js/components/ui/alert/index.ts -> resources/js/components/ui/alert/Alert.vue`
- 2-file cycle: `resources/js/components/ui/button/Button.vue -> resources/js/components/ui/button/index.ts -> resources/js/components/ui/button/Button.vue`
- 3-file cycle: `resources/js/components/ui/sidebar/SidebarMenuButton.vue -> resources/js/components/ui/sidebar/SidebarMenuButtonChild.vue -> resources/js/components/ui/sidebar/index.ts -> resources/js/components/ui/sidebar/SidebarMenuButton.vue`

## Communities (195 total, 67 thin omitted)

### Community 0 - "Folder"
Cohesion: 0.12
Nodes (10): {closure#1}(), {closure#1}(), WrapInNewFolder, {closure#2}(), {closure#3}(), {closure#2}(), Folder, {closure#1}() (+2 more)

### Community 1 - "ParseVoiceCommand"
Cohesion: 0.06
Nodes (20): {closure#1}(), {closure#2}(), {closure#5}(), {closure#6}(), {closure#7}(), ParseVoiceCommand, {closure#10}(), {closure#11}() (+12 more)

### Community 2 - "Board"
Cohesion: 0.18
Nodes (6): {closure#8}(), {closure#1}(), {closure#1}(), Board, BoardPolicy, {closure#26}()

### Community 3 - "reka-ui"
Cohesion: 0.05
Nodes (37): reka-ui, emits, forwarded, props, props, props, emits, forwarded (+29 more)

### Community 4 - "Illuminate\Foundation\Http\FormRequest"
Cohesion: 0.06
Nodes (10): CreateNewUser, ResetUserPassword, PasswordValidationRules, SecurityController, BoardRequest, FolderRequest, WrapFolderRequest, PasswordUpdateRequest (+2 more)

### Community 5 - "button/index.ts"
Cohesion: 0.08
Nodes (12): passwordInput, Props, props, { verify, isLoading, error, isSupported }, inputRef, props, showPassword, Props (+4 more)

### Community 6 - "@lucide/vue"
Cohesion: 0.07
Nodes (21): @lucide/vue, delegatedProps, emits, forwarded, props, delegatedProps, emits, forwarded (+13 more)

### Community 7 - "SystemTest.php"
Cohesion: 0.11
Nodes (4): {closure#5}(), GET /(), {closure#12}(), {closure#14}()

### Community 8 - "@vueuse/core"
Cohesion: 0.05
Nodes (35): class-variance-authority, @vueuse/core, delegatedProps, props, badgeVariants, BadgeVariants, delegatedProps, props (+27 more)

### Community 9 - "GalaxyView.vue"
Cohesion: 0.04
Nodes (50): autoRotate, bornAfter(), card, choose(), collapsed, container, dayLabel(), expandTo() (+42 more)

### Community 10 - "Edit.vue"
Cohesion: 0.04
Nodes (58): vue-sonner@^2.0.0, vue-sonner, cleanTitle(), firstLine(), applyType(), boardHref, body, changeProperties() (+50 more)

### Community 11 - "Illuminate\Contracts\JsonSchema\JsonSchema"
Cohesion: 0.12
Nodes (11): ClaudeContext, {closure#4}(), GetBoard, GetNote, ListBoards, ListEvents, {closure#1}(), ListNotes (+3 more)

### Community 12 - "EditorToolbar.vue"
Cohesion: 0.08
Nodes (22): checklist, copySelection(), cursorPlaced, dictating, emit, formatButtons, formatOpen, insertDictated() (+14 more)

### Community 13 - "VoiceCommand.vue"
Cohesion: 0.08
Nodes (30): busy, canListen, Choice, choices, close(), expanded, flash, focusInput() (+22 more)

### Community 14 - "useAppearance.ts"
Cohesion: 0.16
Nodes (17): { appearance, updateAppearance }, tabs, appearance, getStoredAppearance(), handleSystemThemeChange(), initializeTheme(), LIGHT_ONLY_THEMES, mediaQuery() (+9 more)

### Community 15 - "calendar/Index.vue"
Cohesion: 0.11
Nodes (19): Birthday, byDay, CalendarEvent, creating, days, go(), isoDate(), monthDate (+11 more)

### Community 16 - "boards/Show.vue"
Cohesion: 0.05
Nodes (48): nextSpeed(), looseString(), Rect, Route, TAB, sendJson(), xsrfToken(), backHref (+40 more)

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
Cohesion: 0.12
Nodes (16): placeTile(), cancelDrag(), cells, choices, clamp(), Drag, drag, endDrag() (+8 more)

### Community 21 - "bootstrap/app.php"
Cohesion: 0.06
Nodes (17): BoardList, NoteController, ConnectorController, EnsureAdmin, HandleAppearance, IntendedRedirect, {closure#1}(), {closure#10}() (+9 more)

### Community 22 - "TwoFactorSetupModal.vue"
Cohesion: 0.07
Nodes (16): Props, props, uniqueErrors, code, { copy, copied }, isOpen, modalConfig, pinInputContainerRef (+8 more)

### Community 23 - "Regeln"
Cohesion: 0.08
Nodes (24): {closure#2}(), NoteHtml, {closure#2}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), {closure#6}() (+16 more)

### Community 24 - "vue"
Cohesion: 0.05
Nodes (29): vue, sidebarMenuButtonVariants, SidebarMenuButtonVariants, props, props, props, props, props (+21 more)

### Community 25 - "types/index.ts"
Cohesion: 0.09
Nodes (11): className, Props, props, Props, Props, Props, stops, { breadcrumbs = [] } (+3 more)

### Community 26 - "Sidebar.vue"
Cohesion: 0.09
Nodes (15): emits, forwarded, props, props, delegatedProps, props, props, props (+7 more)

### Community 27 - "boardRouting.ts"
Cohesion: 0.14
Nodes (23): anchor(), Bezier, bezierAt(), catmullRom(), center(), densify(), gridPath(), Heap (+15 more)

### Community 28 - "notes/Index.vue"
Cohesion: 0.07
Nodes (18): backDropKey, backHref, backLabel, boardDialog, confirmDelete, creating, deleting, folderDialog (+10 more)

### Community 30 - "lib/utils.ts"
Cohesion: 0.07
Nodes (24): props, props, props, alertVariants, AlertVariants, props, props, props (+16 more)

### Community 33 - "dependencies"
Cohesion: 0.10
Nodes (21): dependencies, class-variance-authority@^0.7.1, clsx@^2.1.1, @fontsource/instrument-sans@^5.3.0, @fontsource-variable/bricolage-grotesque@^5.3.0, @inertiajs/vue3@^3.0.0, @lucide/vue@^1.17.0, reka-ui@^2.9.8 (+13 more)

### Community 34 - "Connector.vue"
Cohesion: 0.09
Nodes (15): typeIcons, formatListDate(), formatLongDate(), long, short, startOfDay(), time, weekday (+7 more)

### Community 36 - "TwoFactorRecoveryCodes.vue"
Cohesion: 0.09
Nodes (12): { hasSetupData, clearTwoFactorAuthData }, showSetupModal, isRecoveryCodesVisible, recoveryCodeSectionRef, { recoveryCodesList, fetchRecoveryCodes, errors }, errors, hasSetupData, manualSetupKey (+4 more)

### Community 37 - "VoiceWriteTest.php"
Cohesion: 0.32
Nodes (15): {closure#1}(), {closure#10}(), {closure#11}(), {closure#12}(), {closure#13}(), {closure#2}(), {closure#3}(), {closure#4}() (+7 more)

### Community 38 - "with"
Cohesion: 0.10
Nodes (20): runs-on, steps, jobs, ci, name, on, pull_request, push (+12 more)

### Community 40 - "package.json"
Cohesion: 0.13
Nodes (15): optionalDependencies, @laravel/multiplex@^0.4.1, lightningcss-linux-x64-gnu@^1.29.1, lightningcss-win32-x64-msvc@^1.29.1, @rollup/rollup-linux-x64-gnu@4.9.5, @rollup/rollup-win32-x64-msvc@4.9.5, @tailwindcss/oxide-linux-x64-gnu@^4.0.1, @tailwindcss/oxide-win32-x64-msvc@^4.0.1 (+7 more)

### Community 41 - "InputOTPSlot.vue"
Cohesion: 0.10
Nodes (16): vue-input-otp@^0.3.2, vue-input-otp, delegatedProps, emits, forwarded, props, delegatedProps, forwarded (+8 more)

### Community 42 - "Inertia\Response"
Cohesion: 0.08
Nodes (8): LoadHandbook, Controller, HelpController, PaletteController, {closure#1}(), ProfileController, ThemeController, Themes

### Community 43 - "Notes auf den Server bringen"
Cohesion: 0.11
Nodes (17): 1. DNS, 2. Installationsskript auf den Server kopieren und starten, 3. Konto anlegen, Claude-Connector, Einmalig: Installation, Mikrofon für Sprachbefehle, Notes auf den Server bringen, PHP nach dem Update neu laden (einmalig nachziehen) (+9 more)

### Community 44 - "compilerOptions"
Cohesion: 0.10
Nodes (20): compilerOptions, allowJs, esModuleInterop, forceConsistentCasingInFileNames, isolatedModules, jsx, jsxImportSource, lib (+12 more)

### Community 45 - "performStep"
Cohesion: 0.22
Nodes (18): cancel(), choose(), collapse(), confirmPending(), done(), failed(), performStep(), pickChoice() (+10 more)

### Community 46 - "User"
Cohesion: 0.09
Nodes (5): RemoteControl, {closure#2}(), {closure#3}(), User, {closure#2}()

### Community 47 - "ServerTasks"
Cohesion: 0.13
Nodes (5): SystemController, {closure#1}(), {closure#2}(), ServerTasks, {closure#1}()

### Community 48 - "global.d.ts"
Cohesion: 0.09
Nodes (20): Auth, Passkey, TwoFactorConfigContent, User, @inertiajs/core, InertiaConfig, vite/client, ImportMeta (+12 more)

### Community 49 - "Database\Factories\UserFactory"
Cohesion: 0.12
Nodes (3): BoardFactory, FolderFactory, NoteFactory

### Community 50 - "SidebarProvider.vue"
Cohesion: 0.16
Nodes (14): emits, isMobile, open, openMobile, props, setOpen(), state, toggleSidebar() (+6 more)

### Community 53 - "AppSidebar.vue"
Cohesion: 0.10
Nodes (13): activeFolderId, activeNoteId, isAdmin, { isCurrentUrl, isCurrentOrParentUrl }, openPalette(), page, pinned, pinnedOpen (+5 more)

### Community 54 - "NoteProperties.vue"
Cohesion: 0.11
Nodes (17): addRef(), addValue(), drafts, emit, fields, icons, ids(), onDraftKey() (+9 more)

### Community 56 - "Illuminate\Http\RedirectResponse"
Cohesion: 0.14
Nodes (5): SaveFolder, BoardController, FolderController, LinkPreviewController, ShareController

### Community 57 - "now"
Cohesion: 0.15
Nodes (6): {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), EmailVerificationTest, {closure#1}()

### Community 58 - "workspace.ts"
Cohesion: 0.16
Nodes (19): appPath(), fits(), freeCell(), GRID, inGrid(), interceptBesideClicks(), isWorkspacePage(), load() (+11 more)

### Community 59 - "ParagraphReorder.vue"
Cohesion: 0.13
Nodes (17): @tiptap/core@3.33.1, @tiptap/core, autoScroll(), changed, draggingKey, emit, { groups, gaps }, Item (+9 more)

### Community 61 - "CommandPalette.vue"
Cohesion: 0.10
Nodes (19): active, choose(), commands, found, go(), Item, items, onGlobalKey() (+11 more)

### Community 62 - "dragMove.ts"
Cohesion: 0.20
Nodes (14): onKey(), attach(), cancelPress(), autoScroll(), begin(), DragElement, DragSource, findTarget() (+6 more)

### Community 63 - "Note"
Cohesion: 0.08
Nodes (11): {closure#2}(), {closure#1}(), {closure#4}(), {closure#2}(), {closure#3}(), Note, NotePolicy, NoteLinks (+3 more)

### Community 64 - "Regeln"
Cohesion: 0.11
Nodes (9): {closure#3}(), NotesFormat, CalendarController, GalaxyController, {closure#1}(), {closure#1}(), Calendar, NoteTypes (+1 more)

### Community 65 - "noteEditor.ts"
Cohesion: 0.12
Nodes (19): @tiptap/extensions@3.33.1, @tiptap/pm@3.33.1, @tiptap/starter-kit@3.33.1, @tiptap/extensions, @tiptap/pm, @tiptap/starter-kit, Checklist, FileBlock (+11 more)

### Community 67 - "aliases"
Cohesion: 0.12
Nodes (15): aliases, components, composables, lib, ui, utils, iconLibrary, $schema (+7 more)

### Community 68 - "App\Models\Board"
Cohesion: 0.05
Nodes (15): {closure#1}(), {closure#10}(), {closure#11}(), {closure#12}(), {closure#6}(), {closure#7}(), {closure#9}(), {closure#1}() (+7 more)

### Community 69 - "Illuminate\Database\Schema\Blueprint"
Cohesion: 0.15
Nodes (9): {closure#1}(), {closure#2}(), {closure#3}(), {closure#1}(), {closure#3}(), {closure#5}(), {closure#6}(), {closure#1}() (+1 more)

### Community 70 - "TransferController.php"
Cohesion: 0.18
Nodes (3): ExportNotes, ImportNotes, TransferController

### Community 71 - "PerformVoiceAction"
Cohesion: 0.18
Nodes (4): DeleteFolder, {closure#4}(), {closure#8}(), PerformVoiceAction

### Community 72 - "transfer/Index.vue"
Cohesion: 0.12
Nodes (15): blockers(), options, buildFolderTree(), descendantIds(), flattenFolderTree(), folderDropBlockers(), FolderNode, subfolderBlockers() (+7 more)

### Community 73 - "System.vue"
Cohesion: 0.12
Nodes (8): busy, data, Payload, percent, props, savingRegistration, stateLabel, UpdateStatus

### Community 74 - "HandleInertiaRequests.php"
Cohesion: 0.22
Nodes (4): {closure#2}(), {closure#4}(), {closure#5}(), HandleInertiaRequests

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
Cohesion: 0.17
Nodes (11): Claude verbinden, Der Claude-Ordner – was Claude immer wissen soll, Die Werkzeuge im Überblick, Einrichten, In der offenen App zeigen, Notizen verbinden lassen, Personen und Termine, Sicherheit (+3 more)

### Community 79 - "scripts"
Cohesion: 0.15
Nodes (13): scripts, ci:check, dev, lint, lint:check, post-autoload-dump, post-create-project-cmd, post-root-package-install (+5 more)

### Community 80 - "TestCase"
Cohesion: 0.22
Nodes (4): {closure#1}(), PasswordConfirmationTest, ExampleTest, TestCase

### Community 81 - "remoteCommands.ts"
Cohesion: 0.15
Nodes (8): AppCommand, Handler, handlers, provideViewContext(), startRemotePolling(), poll(), ViewContext, waiting

### Community 82 - "Welcome.vue"
Cohesion: 0.09
Nodes (18): @inertiajs/vue3, Props, page, { title = '', description = '' }, initializeFlashToast(), DemoFolder, DemoNote, demoTree (+10 more)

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

### Community 88 - "PasskeyRegister.vue"
Cohesion: 0.22
Nodes (6): @laravel/passkeys@^0.2.0, @laravel/passkeys, emit, name, { register, isLoading, error, isSupported }, showForm

### Community 89 - "LinkPreview"
Cohesion: 0.14
Nodes (7): {closure#1}(), LinkPreview, {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), previewWith()

### Community 90 - "Connector.vue"
Cohesion: 0.11
Nodes (13): Props, { isCurrentUrl }, currentUrlReactive, page, useCurrentUrl(), isCurrentOrParentUrl(), isCurrentUrl(), whenCurrentUrl() (+5 more)

### Community 91 - "Erste Schritte"
Cohesion: 0.29
Nodes (6): Als App auf den Home-Bildschirm, Anmelden, Die erste Notiz, Die Seitenleiste, Die Startseite, Erste Schritte

### Community 92 - "ConnectorTest.php"
Cohesion: 0.11
Nodes (12): {closure#1}(), {closure#2}(), {closure#4}(), {closure#5}(), {closure#6}(), {closure#7}(), instructionsFor(), {closure#1}() (+4 more)

### Community 93 - "TypedNotesTest.php"
Cohesion: 0.12
Nodes (12): CreateFolder, CreateNote, DeleteFolder, DeleteNote, UpdateNote, WriteTool, {closure#1}(), {closure#2}() (+4 more)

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

### Community 100 - "Appearance.vue"
Cohesion: 0.21
Nodes (9): applyTheme(), initializeThemes(), isLightOnly(), ThemeId, THEMES, choose(), current, page (+1 more)

### Community 101 - "WriteToolsTest.php"
Cohesion: 0.26
Nodes (8): {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), {closure#6}(), {closure#7}(), writer()

### Community 102 - "galaxyScene.ts"
Cohesion: 0.12
Nodes (15): ageGlow(), CORE_HOLE, G_NOTES, GalaxyLayout, seeded(), BOARD_STRING, DiscStar, GALAXY_STRING (+7 more)

### Community 103 - "Security.vue"
Cohesion: 0.10
Nodes (12): Props, Props, Props, Chapter, props, query, results, snippet() (+4 more)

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
Cohesion: 0.14
Nodes (13): fetchLinkPreview(), firstUrl(), LinkPreview, loneUrl(), editorText(), addLinkPreview(), attachFiles(), chooseLink() (+5 more)

### Community 110 - "App\Models\Folder"
Cohesion: 0.07
Nodes (14): {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), {closure#1}(), {closure#3}(), {closure#10}(), {closure#5}() (+6 more)

### Community 111 - "Roadmap"
Cohesion: 0.17
Nodes (11): Bedienung, Danach, Galaxie, Grundlagen, Komfort, Notizen mit Typ und Eigenschaften, Roadmap, Später (+3 more)

### Community 112 - "install-server.sh"
Cohesion: 0.60
Nodes (5): as_app(), die(), say(), install-server.sh script, warn()

### Community 113 - "psr-4"
Cohesion: 0.40
Nodes (5): autoload, psr-4, App\\, Database\\Factories\\, Database\\Seeders\\

### Community 114 - "laravel"
Cohesion: 0.40
Nodes (5): extra, laravel, post-create-project, dont-discover, installer

### Community 118 - "AvatarFallback.vue"
Cohesion: 0.25
Nodes (4): props, delegatedProps, props, props

### Community 124 - "MarkdownNoteTest.php"
Cohesion: 0.09
Nodes (7): {closure#1}(), {closure#3}(), {closure#11}(), {closure#5}(), {closure#8}(), {closure#9}(), markdownNote()

### Community 125 - "NoteTypeTest.php"
Cohesion: 0.21
Nodes (6): {closure#1}(), {closure#5}(), {closure#6}(), {closure#8}(), {closure#9}(), person()

### Community 126 - "speech.ts"
Cohesion: 0.29
Nodes (7): api, createRecognition(), isBrave, noSpeechHint, Recognition, Recognizer, SpeechResultList

### Community 129 - "CLAUDE.md – Notes"
Cohesion: 0.33
Nodes (5): Arbeitsweise, Befehle, CLAUDE.md – Notes, graphify, Stack

### Community 130 - "package.json"
Cohesion: 0.09
Nodes (30): @inertiajs/vite@^3.0.0, laravel-vite-plugin@^3.0.0, devDependencies, concurrently@^10.0.3, @laravel/vite-plugin-wayfinder@^0.1.3, @tailwindcss/vite@^4.1.11, @types/node@^22.13.5, @types/three@0.187.0 (+22 more)

### Community 134 - "UserMenuContent.vue"
Cohesion: 0.12
Nodes (4): { isMobile, state }, page, user, Props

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

### Community 159 - "Laravel\Fortify\Features"
Cohesion: 0.23
Nodes (3): {closure#1}(), {closure#1}(), {closure#2}()

### Community 160 - "galaxyLayout.ts"
Cohesion: 0.15
Nodes (16): advance(), buildLayout(), cloudRadius(), FolderNode, GalaxyFolder, GalaxyNote, kepler(), NoteNode (+8 more)

### Community 162 - "Kalender"
Cohesion: 0.33
Nodes (5): Geburtstage, Kalender, Monat und Tag, Per Sprache oder über Claude, Termin anlegen

### Community 163 - "SheetContent.vue"
Cohesion: 0.22
Nodes (7): delegatedProps, emits, forwarded, props, SheetContentProps, delegatedProps, props

### Community 166 - "2026_12_08_000001_add_galaxy_board.php"
Cohesion: 0.40
Nodes (3): {closure#1}(), {closure#2}(), up()

### Community 167 - "addTile"
Cohesion: 0.29
Nodes (7): addTile(), newKey(), updateTile(), add(), frameKey(), onCommand(), onMessage()

### Community 170 - ".handle"
Cohesion: 0.22
Nodes (3): {closure#1}(), LinkNotes, {closure#1}()

### Community 171 - "0001_01_01_000002_create_jobs_table.php"
Cohesion: 0.33
Nodes (3): {closure#1}(), {closure#2}(), {closure#3}()

### Community 179 - "Input.vue"
Cohesion: 0.50
Nodes (3): emits, modelValue, props

### Community 180 - "dialog/index.ts"
Cohesion: 0.06
Nodes (23): emits, forwarded, props, props, delegatedProps, emits, forwarded, props (+15 more)

### Community 181 - "SidebarMenuSkeleton.vue"
Cohesion: 0.25
Nodes (4): props, width, props, SkeletonProps

### Community 182 - "2026_12_06_000001_add_claude_permissions_and_remote_commands.php"
Cohesion: 0.33
Nodes (3): {closure#1}(), {closure#2}(), {closure#3}()

### Community 185 - "2026_12_03_000001_create_boards_tables.php"
Cohesion: 0.33
Nodes (3): {closure#1}(), {closure#2}(), {closure#3}()

### Community 189 - "Übersicht"
Cohesion: 0.50
Nodes (3): Anordnen, Felder füllen, Übersicht

### Community 190 - "button/index.ts"
Cohesion: 0.18
Nodes (8): Props, props, buttonVariants, ButtonVariants, previewing, props, textValue, titleValue

## Knowledge Gaps
- **67 thin communities (<3 nodes) omitted from report** — run `graphify query` to explore isolated nodes.

## Suggested Questions
_Questions this graph is uniquely positioned to answer:_

- **Why does `Regeln` connect `Regeln` to `Folder`, `CLAUDE.md – Notes`, `ParseVoiceCommand`, `Board`, `Illuminate\Foundation\Http\FormRequest`, `SystemTest.php`, `Attachment`, `Regeln`, `NotesKnowledge`, `galaxyLayout.ts`, `Inertia\Response`, `.handle`, `performStep`, `User`, `ServerTasks`, `GalaxyScene`, `Illuminate\Http\RedirectResponse`, `workspace.ts`, `ParagraphReorder.vue`, `Note`, `noteEditor.ts`, `TransferController.php`, `PerformVoiceAction`, `remoteCommands.ts`, `ConnectorTest.php`, `TypedNotesTest.php`, `galaxyScene.ts`?**
  _High betweenness centrality (0.432) - this node is a cross-community bridge._
- **Should `Folder` be split into smaller, more focused modules?**
  _Cohesion score 0.1206896551724138 - nodes in this community are weakly interconnected._
- **Why does `vue` connect `vue` to `package.json`, `reka-ui`, `button/index.ts`, `UserMenuContent.vue`, `@lucide/vue`, `@vueuse/core`, `GalaxyView.vue`, `Edit.vue`, `EditorToolbar.vue`, `VoiceCommand.vue`, `useAppearance.ts`, `calendar/Index.vue`, `boards/Show.vue`, `FolderDialog.vue`, `SelectContent.vue`, `workspace/Index.vue`, `TwoFactorSetupModal.vue`, `types/index.ts`, `Sidebar.vue`, `FileBlockView.vue`, `notes/Index.vue`, `lib/utils.ts`, `galaxyLayout.ts`, `dependencies`, `Connector.vue`, `SheetContent.vue`, `TwoFactorRecoveryCodes.vue`, `InputOTPSlot.vue`, `global.d.ts`, `SidebarProvider.vue`, `Input.vue`, `dialog/index.ts`, `AppSidebar.vue`, `NoteProperties.vue`, `SidebarMenuSkeleton.vue`, `workspace.ts`, `ParagraphReorder.vue`, `CommandPalette.vue`, `button/index.ts`, `dragMove.ts`, `transfer/Index.vue`, `System.vue`, `TooltipContent.vue`, `Welcome.vue`, `UserInfo.vue`, `PasskeyRegister.vue`, `Connector.vue`, `Appearance.vue`, `Security.vue`, `AvatarFallback.vue`?**
  _High betweenness centrality (0.181) - this node is a cross-community bridge._
- **Should `ParseVoiceCommand` be split into smaller, more focused modules?**
  _Cohesion score 0.06316590563165905 - nodes in this community are weakly interconnected._
- **Why does `User` connect `User` to `Folder`, `ParseVoiceCommand`, `Board`, `Illuminate\Foundation\Http\FormRequest`, `PasswordResetTest.php`, `Illuminate\Contracts\JsonSchema\JsonSchema`, `Attachment`, `Regeln`, `BoardTest.php`, `Laravel\Fortify\Features`, `NotesKnowledge`, `HelpTest.php`, `NoteTest.php`, `FolderTest.php`, `VoiceWriteTest.php`, `Inertia\Response`, `GalaxyTest.php`, `Database\Factories\UserFactory`, `Illuminate\Http\RedirectResponse`, `now`, `App\Mcp\Tools\ShowInApp`, `ThemeTest.php`, `Note`, `App\Models\Board`, `TransferController.php`, `PerformVoiceAction`, `TestCase`, `ConnectorTest.php`, `TypedNotesTest.php`, `ProfileUpdateTest`, `WriteToolsTest.php`, `NotesServerTest.php`, `FolderTemplateTest.php`, `MarkdownNoteTest.php`, `DatabaseSeeder.php`?**
  _High betweenness centrality (0.137) - this node is a cross-community bridge._
- **Should `reka-ui` be split into smaller, more focused modules?**
  _Cohesion score 0.04716981132075472 - nodes in this community are weakly interconnected._
- **Should `Illuminate\Foundation\Http\FormRequest` be split into smaller, more focused modules?**
  _Cohesion score 0.055218855218855216 - nodes in this community are weakly interconnected._