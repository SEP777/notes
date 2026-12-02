# Graph Report - notes  (2026-12-02)

## Corpus Check
- 481 files · ~145,994 words
- Verdict: corpus is large enough that graph structure adds value.
- Unclassified: 31 file(s) not represented in the graph (top: (none) 17, .service 4, .conf 2)

## Summary
- 3378 nodes · 7003 edges · 195 communities (128 shown, 67 thin omitted)
- Extraction: 96% EXTRACTED · 4% INFERRED · 0% AMBIGUOUS · INFERRED: 296 edges (avg confidence: 0.88)
- Token cost: 0 input · 0 output

## Graph Freshness
- Built from commit: `617ecdf2`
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
- HelpTest.php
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
- BoardTest.php
- AlertError.vue
- NotesKnowledge
- dependencies
- Connector.vue
- resources_js_components_ui_button_index_button
- AppSidebar.vue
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
- App\Models\Folder
- NoteProperties.vue
- GalaxyScene
- Illuminate\Http\Request
- now
- save
- ParagraphReorder.vue
- System.vue
- ParagraphReorder.vue
- Note
- Regeln
- UserMenuContent.vue
- Welcome.vue
- aliases
- App\Models\Board
- Illuminate\Database\Schema\Blueprint
- App\Models\Note
- PerformVoiceAction
- transfer/Index.vue
- SystemTest.php
- ImportNotes.php
- Sprachbefehle
- TooltipContent.vue
- Notizen schreiben
- Claude verbinden
- scripts
- TestCase
- CommandPalette.vue
- galaxyScene.ts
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
- UserInfo.vue
- WriteToolsTest.php
- AppSidebarLayout.vue
- Heading.vue
- NotesServerTest.php
- Administration
- config
- scripts
- linkPreview.ts
- CalendarTest.php
- dragMove.ts
- Roadmap
- install-server.sh
- psr-4
- laravel
- FilePreview
- gridPath
- AvatarFallback.vue
- FolderTemplateTest.php
- 2026_11_30_000001_create_folders_and_notes_tables.php
- PasskeyRegister.vue
- 2026_12_04_000002_create_oauth_access_tokens_table.php
- 2026_12_04_000004_create_oauth_clients_table.php
- MarkdownNoteTest.php
- NoteTypeTest.php
- sendJson
- DatabaseSeeder.php
- 2026_12_10_000001_add_claude_folder_to_users.php
- Regeln
- vite.config.ts
- pnpm-workspace.yaml
- AttachmentTest.php
- FileBlockView.vue
- Import & Export
- Verschieben und Ordnen
- Suchen
- SecurityTest.php
- galaxyLayout.ts
- AuthenticationTest
- Kalender
- SheetContent.vue
- NoteRequest
- 2026_12_08_000001_add_galaxy_board.php
- resources_js_routes_notes_index
- Database\Factories\UserFactory
- App\Mcp\Tools\ListNotes
- 2026_12_06_000001_add_claude_permissions_and_remote_commands.php
- 0001_01_01_000002_create_jobs_table.php
- GalaxyTest.php
- 2026_12_04_000003_create_oauth_refresh_tokens_table.php
- 2025_08_14_170933_add_two_factor_columns_to_users_table.php
- 2026_12_11_000001_add_markdown_to_notes.php
- Illuminate\Database\Migrations\Migration
- 2026_12_04_000005_create_oauth_device_codes_table.php
- 2026_12_12_000001_add_type_to_notes.php
- WriteTool
- dialog/index.ts
- 0001_01_01_000001_create_cache_table.php
- SidebarMenuSkeleton.vue
- 2026_12_09_000001_add_template_to_folders.php
- 2026_12_13_000001_add_inbox_folder_to_users.php
- 2026_12_03_000001_create_boards_tables.php
- 2026_12_01_000001_add_custom_title_to_notes_table.php
- 2026_12_16_000001_allow_half_galaxy_speed.php
- Übersicht
- 2026_11_27_000001_add_is_admin_to_users_table.php
- 2026_12_15_000001_add_pinned_to_folders.php
- 2026_12_15_000002_add_galaxy_speed_to_users.php
- @tiptap/extensions

## God Nodes (most connected - your core abstractions)
1. `vue` - 149 edges
2. `User` - 117 edges
3. `cn()` - 94 edges
4. `reka-ui` - 78 edges
5. `Regeln` - 76 edges
6. `@inertiajs/vue3` - 64 edges
7. `Folder` - 60 edges
8. `Note` - 60 edges
9. `@lucide/vue` - 60 edges
10. `@vueuse/core` - 46 edges

## Surprising Connections (you probably didn't know these)
- `Komfort` --references--> `NoteHtml`  [INFERRED]
  ROADMAP.md → app/Support/NoteHtml.php
- `Später` --references--> `ServerTasks`  [INFERRED]
  ROADMAP.md → app/System/ServerTasks.php
- `Regeln` --references--> `UploadLinkController`  [INFERRED]
  CLAUDE.md → app/Http/Controllers/Notes/UploadLinkController.php
- `Regeln` --references--> `SaveFolder`  [INFERRED]
  CLAUDE.md → app/Actions/Folders/SaveFolder.php
- `Regeln` --references--> `StoreAttachment`  [INFERRED]
  CLAUDE.md → app/Actions/Notes/StoreAttachment.php

## Import Cycles
- 2-file cycle: `resources/js/components/ui/badge/Badge.vue -> resources/js/components/ui/badge/index.ts -> resources/js/components/ui/badge/Badge.vue`
- 2-file cycle: `resources/js/components/ui/alert/Alert.vue -> resources/js/components/ui/alert/index.ts -> resources/js/components/ui/alert/Alert.vue`
- 2-file cycle: `resources/js/components/ui/button/Button.vue -> resources/js/components/ui/button/index.ts -> resources/js/components/ui/button/Button.vue`
- 3-file cycle: `resources/js/components/ui/sidebar/SidebarMenuButton.vue -> resources/js/components/ui/sidebar/SidebarMenuButtonChild.vue -> resources/js/components/ui/sidebar/index.ts -> resources/js/components/ui/sidebar/SidebarMenuButton.vue`

## Communities (195 total, 67 thin omitted)

### Community 0 - "Folder"
Cohesion: 0.09
Nodes (14): {closure#1}(), SaveFolder, {closure#1}(), WrapInNewFolder, FolderController, {closure#2}(), {closure#4}(), {closure#5}() (+6 more)

### Community 1 - "ParseVoiceCommand"
Cohesion: 0.05
Nodes (36): {closure#1}(), {closure#2}(), {closure#5}(), {closure#6}(), {closure#7}(), ParseVoiceCommand, {closure#1}(), {closure#1}() (+28 more)

### Community 2 - "Board"
Cohesion: 0.11
Nodes (10): {closure#8}(), {closure#1}(), BoardController, {closure#1}(), {closure#4}(), {closure#1}(), {closure#2}(), {closure#1}() (+2 more)

### Community 3 - "reka-ui"
Cohesion: 0.05
Nodes (37): reka-ui, emits, forwarded, props, props, props, emits, forwarded (+29 more)

### Community 4 - "Illuminate\Foundation\Http\FormRequest"
Cohesion: 0.07
Nodes (9): CreateNewUser, PasswordValidationRules, ProfileValidationRules, FolderRequest, WrapFolderRequest, PasswordUpdateRequest, ProfileDeleteRequest, ProfileUpdateRequest (+1 more)

### Community 5 - "button/index.ts"
Cohesion: 0.05
Nodes (25): Props, props, { verify, isLoading, error, isSupported }, inputRef, props, showPassword, Props, Props (+17 more)

### Community 6 - "@lucide/vue"
Cohesion: 0.07
Nodes (21): @lucide/vue, delegatedProps, emits, forwarded, props, delegatedProps, emits, forwarded (+13 more)

### Community 8 - "@vueuse/core"
Cohesion: 0.05
Nodes (35): class-variance-authority, @vueuse/core, delegatedProps, props, badgeVariants, BadgeVariants, delegatedProps, props (+27 more)

### Community 9 - "GalaxyView.vue"
Cohesion: 0.04
Nodes (50): autoRotate, bornAfter(), card, choose(), collapsed, container, dayLabel(), expandTo() (+42 more)

### Community 10 - "Edit.vue"
Cohesion: 0.04
Nodes (33): boardHref, body, confirmDelete, deleting, exportFormats, fileInput, folder, folderColor (+25 more)

### Community 11 - "Illuminate\Contracts\JsonSchema\JsonSchema"
Cohesion: 0.12
Nodes (10): {closure#2}(), ClaudeContext, CreateFolder, DeleteFolder, DeleteNote, GetNote, ListBoards, ListEvents (+2 more)

### Community 12 - "EditorToolbar.vue"
Cohesion: 0.08
Nodes (27): checklist, copySelection(), cursorPlaced, dictating, emit, formatButtons, formatOpen, insertDictated() (+19 more)

### Community 13 - "VoiceCommand.vue"
Cohesion: 0.07
Nodes (30): busy, canListen, Choice, choices, close(), expanded, flash, focusInput() (+22 more)

### Community 14 - "useAppearance.ts"
Cohesion: 0.10
Nodes (28): @inertiajs/vue3, { appearance, updateAppearance }, tabs, appearance, getStoredAppearance(), handleSystemThemeChange(), initializeTheme(), LIGHT_ONLY_THEMES (+20 more)

### Community 15 - "calendar/Index.vue"
Cohesion: 0.12
Nodes (19): Birthday, byDay, CalendarEvent, creating, days, go(), isoDate(), monthDate (+11 more)

### Community 16 - "boards/Show.vue"
Cohesion: 0.07
Nodes (33): backHref, BoardLink, bringToFront(), byId, Card, cards, clampScale(), computeRoutes() (+25 more)

### Community 17 - "Attachment"
Cohesion: 0.13
Nodes (5): StoreAttachment, AttachmentController, Attachment, {closure#1}(), AttachmentPolicy

### Community 18 - "FolderDialog.vue"
Cohesion: 0.07
Nodes (29): formAction, open, props, emit, open, passwordInput, color, customColor (+21 more)

### Community 19 - "SelectContent.vue"
Cohesion: 0.06
Nodes (19): emits, forwarded, props, delegatedProps, emits, forwarded, props, props (+11 more)

### Community 20 - "workspace/Index.vue"
Cohesion: 0.08
Nodes (41): addTile(), appPath(), fits(), freeCell(), GRID, inGrid(), interceptBesideClicks(), isWorkspacePage() (+33 more)

### Community 21 - "bootstrap/app.php"
Cohesion: 0.10
Nodes (6): EnsureAdmin, HandleAppearance, {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}()

### Community 22 - "TwoFactorSetupModal.vue"
Cohesion: 0.09
Nodes (13): code, { copy, copied }, isOpen, modalConfig, pinInputContainerRef, Props, props, { qrCodeSvg, manualSetupKey, clearSetupData, fetchSetupData, errors } (+5 more)

### Community 23 - "Regeln"
Cohesion: 0.12
Nodes (16): {closure#2}(), {closure#2}(), NoteHtml, {closure#2}(), {closure#6}(), {closure#1}(), {closure#3}(), {closure#6}() (+8 more)

### Community 24 - "vue"
Cohesion: 0.04
Nodes (50): vue, props, props, props, props, props, props, props (+42 more)

### Community 25 - "types/index.ts"
Cohesion: 0.10
Nodes (8): className, Props, props, Props, Props, { breadcrumbs = [] }, BreadcrumbItem, AppVariant

### Community 26 - "Sidebar.vue"
Cohesion: 0.09
Nodes (15): emits, forwarded, props, props, delegatedProps, props, props, props (+7 more)

### Community 27 - "boardRouting.ts"
Cohesion: 0.13
Nodes (25): anchor(), Bezier, bezierAt(), catmullRom(), center(), densify(), hits(), inflate() (+17 more)

### Community 28 - "notes/Index.vue"
Cohesion: 0.06
Nodes (20): typeIcons, vDragMove, backDropKey, backHref, backLabel, boardDialog, confirmDelete, creating (+12 more)

### Community 30 - "AlertError.vue"
Cohesion: 0.20
Nodes (6): Props, props, uniqueErrors, props, alertVariants, AlertVariants

### Community 33 - "dependencies"
Cohesion: 0.08
Nodes (25): dependencies, class-variance-authority@^0.7.1, clsx@^2.1.1, @fontsource/instrument-sans@^5.3.0, @fontsource-variable/bricolage-grotesque@^5.3.0, @inertiajs/vue3@^3.0.0, @lucide/vue@^1.17.0, reka-ui@^2.9.8 (+17 more)

### Community 34 - "Connector.vue"
Cohesion: 0.10
Nodes (18): vue-sonner@^2.0.0, vue-sonner, copyText(), formatListDate(), formatLongDate(), long, short, startOfDay() (+10 more)

### Community 36 - "resources_js_components_ui_button_index_button"
Cohesion: 0.09
Nodes (12): { hasSetupData, clearTwoFactorAuthData }, showSetupModal, isRecoveryCodesVisible, recoveryCodeSectionRef, { recoveryCodesList, fetchRecoveryCodes, errors }, errors, hasSetupData, manualSetupKey (+4 more)

### Community 37 - "AppSidebar.vue"
Cohesion: 0.09
Nodes (18): activeFolderId, activeNoteId, blockers(), isAdmin, { isCurrentUrl, isCurrentOrParentUrl }, openPalette(), page, pinned (+10 more)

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
Cohesion: 0.10
Nodes (16): vue-input-otp@^0.3.2, vue-input-otp, delegatedProps, emits, forwarded, props, delegatedProps, forwarded (+8 more)

### Community 42 - "Controller"
Cohesion: 0.09
Nodes (5): Controller, ProfileController, SecurityController, ThemeController, BoardRequest

### Community 43 - "Notes auf den Server bringen"
Cohesion: 0.11
Nodes (17): 1. DNS, 2. Installationsskript auf den Server kopieren und starten, 3. Konto anlegen, Claude-Connector, Einmalig: Installation, Mikrofon für Sprachbefehle, Notes auf den Server bringen, PHP nach dem Update neu laden (einmalig nachziehen) (+9 more)

### Community 44 - "compilerOptions"
Cohesion: 0.10
Nodes (20): compilerOptions, allowJs, esModuleInterop, forceConsistentCasingInFileNames, isolatedModules, jsx, jsxImportSource, lib (+12 more)

### Community 45 - "performStep"
Cohesion: 0.20
Nodes (19): cancel(), choose(), collapse(), confirmPending(), done(), failed(), listenForAnswer(), performStep() (+11 more)

### Community 46 - "User"
Cohesion: 0.09
Nodes (5): RemoteControl, {closure#3}(), User, FolderPolicy, {closure#2}()

### Community 47 - "ServerTasks"
Cohesion: 0.09
Nodes (6): SystemController, {closure#1}(), {closure#2}(), ServerTasks, {closure#1}(), {closure#5}()

### Community 48 - "global.d.ts"
Cohesion: 0.12
Nodes (17): @inertiajs/core, InertiaConfig, vite/client, ImportMeta, ImportMetaEnv, vue, ComponentCustomProperties, GlobalDirectives (+9 more)

### Community 49 - "Database\Factories\UserFactory"
Cohesion: 0.12
Nodes (3): BoardFactory, FolderFactory, NoteFactory

### Community 50 - "SidebarProvider.vue"
Cohesion: 0.16
Nodes (14): emits, isMobile, open, openMobile, props, setOpen(), state, toggleSidebar() (+6 more)

### Community 53 - "App\Models\Folder"
Cohesion: 0.06
Nodes (17): {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), {closure#1}(), {closure#3}(), GalaxyController, {closure#2}() (+9 more)

### Community 54 - "NoteProperties.vue"
Cohesion: 0.11
Nodes (17): addRef(), addValue(), drafts, emit, fields, icons, ids(), onDraftKey() (+9 more)

### Community 56 - "Illuminate\Http\Request"
Cohesion: 0.10
Nodes (13): NoteController, {closure#2}(), {closure#3}(), PaletteController, RemoteController, IntendedRedirect, {closure#1}(), {closure#10}() (+5 more)

### Community 57 - "now"
Cohesion: 0.18
Nodes (5): {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), EmailVerificationTest

### Community 58 - "save"
Cohesion: 0.16
Nodes (15): applyType(), changeProperties(), chooseType(), dirty(), makeTemplate(), onBeforeUnload(), onHidden(), openBesideNote() (+7 more)

### Community 59 - "ParagraphReorder.vue"
Cohesion: 0.15
Nodes (16): @tiptap/core@3.33.1, @tiptap/core, Checklist, FileBlock, isBlankNode(), joinParagraphs(), noteExtensions(), NoteLink (+8 more)

### Community 61 - "System.vue"
Cohesion: 0.12
Nodes (8): busy, data, Payload, percent, props, savingRegistration, stateLabel, UpdateStatus

### Community 62 - "ParagraphReorder.vue"
Cohesion: 0.14
Nodes (16): autoScroll(), changed, draggingKey, emit, { groups, gaps }, Item, items, list (+8 more)

### Community 63 - "Note"
Cohesion: 0.07
Nodes (12): {closure#2}(), {closure#1}(), {closure#4}(), {closure#2}(), {closure#3}(), Note, NotePolicy, NoteLinks (+4 more)

### Community 64 - "Regeln"
Cohesion: 0.26
Nodes (3): {closure#3}(), {closure#1}(), NoteTypes

### Community 65 - "UserMenuContent.vue"
Cohesion: 0.07
Nodes (11): Props, Props, Props, { isCurrentOrParentUrl }, sidebarNavItems, Props, props, Auth (+3 more)

### Community 66 - "Welcome.vue"
Cohesion: 0.08
Nodes (16): Props, page, { title = '', description = '' }, DemoFolder, DemoNote, demoTree, features, openFolders (+8 more)

### Community 67 - "aliases"
Cohesion: 0.12
Nodes (15): aliases, components, composables, lib, ui, utils, iconLibrary, $schema (+7 more)

### Community 68 - "App\Models\Board"
Cohesion: 0.07
Nodes (13): {closure#1}(), {closure#10}(), {closure#11}(), {closure#12}(), {closure#6}(), {closure#7}(), {closure#9}(), {closure#1}() (+5 more)

### Community 69 - "Illuminate\Database\Schema\Blueprint"
Cohesion: 0.15
Nodes (9): {closure#1}(), {closure#2}(), {closure#3}(), {closure#1}(), {closure#3}(), {closure#5}(), {closure#6}(), {closure#1}() (+1 more)

### Community 70 - "App\Models\Note"
Cohesion: 0.07
Nodes (5): ExportNotes, UploadLinkController, TransferController, {closure#1}(), {closure#3}()

### Community 71 - "PerformVoiceAction"
Cohesion: 0.19
Nodes (4): DeleteFolder, {closure#4}(), {closure#8}(), PerformVoiceAction

### Community 72 - "transfer/Index.vue"
Cohesion: 0.16
Nodes (9): options, buildFolderTree(), flattenFolderTree(), exportUrl, fileInput, folderOptions, form, page (+1 more)

### Community 73 - "SystemTest.php"
Cohesion: 0.11
Nodes (4): {closure#5}(), GET /(), {closure#12}(), {closure#14}()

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
Cohesion: 0.14
Nodes (5): {closure#1}(), PasswordConfirmationTest, ExampleTest, ProfileUpdateTest, TestCase

### Community 81 - "CommandPalette.vue"
Cohesion: 0.08
Nodes (20): active, choose(), commands, found, go(), Item, items, onKey() (+12 more)

### Community 82 - "galaxyScene.ts"
Cohesion: 0.13
Nodes (14): ageGlow(), G_NOTES, GalaxyLayout, seeded(), BOARD_STRING, DiscStar, GALAXY_STRING, glowTexture() (+6 more)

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
Cohesion: 0.29
Nodes (7): cleanTitle(), firstLine(), extensions, headTitle, isBlank, tidyTitle(), titlePlaceholder

### Community 89 - "LinkPreview"
Cohesion: 0.09
Nodes (14): {closure#1}(), LinkPreview, attacher(), {closure#10}(), {closure#3}(), {closure#4}(), {closure#5}(), {closure#6}() (+6 more)

### Community 90 - "AppSidebar.vue"
Cohesion: 0.10
Nodes (14): Props, { isCurrentUrl }, { isMobile, state }, page, user, currentUrlReactive, page, useCurrentUrl() (+6 more)

### Community 91 - "Erste Schritte"
Cohesion: 0.29
Nodes (6): Als App auf den Home-Bildschirm, Anmelden, Die erste Notiz, Die Seitenleiste, Die Startseite, Erste Schritte

### Community 92 - "ConnectorTest.php"
Cohesion: 0.11
Nodes (12): {closure#1}(), {closure#2}(), {closure#4}(), {closure#5}(), {closure#6}(), {closure#7}(), instructionsFor(), {closure#1}() (+4 more)

### Community 93 - "TypedNotesTest.php"
Cohesion: 0.22
Nodes (8): NotesServer, SearchNotes, {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), typedWriter()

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

### Community 100 - "UserInfo.vue"
Cohesion: 0.19
Nodes (8): { getInitials }, Props, props, showAvatar, getInitial(), getInitials(), useInitials(), UseInitialsReturn

### Community 101 - "WriteToolsTest.php"
Cohesion: 0.26
Nodes (8): {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), {closure#6}(), {closure#7}(), writer()

### Community 102 - "AppSidebarLayout.vue"
Cohesion: 0.16
Nodes (10): onGlobalKey(), Props, stops, forwardPaletteKey(), isPaletteKey(), paletteOpen, togglePalette(), startRemotePolling() (+2 more)

### Community 103 - "Heading.vue"
Cohesion: 0.21
Nodes (8): Props, Chapter, props, query, results, snippet(), terms, ChapterLink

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
Cohesion: 0.13
Nodes (14): fetchLinkPreview(), firstUrl(), LinkPreview, loneUrl(), editorText(), addLinkPreview(), attachFiles(), chooseLink() (+6 more)

### Community 110 - "dragMove.ts"
Cohesion: 0.26
Nodes (12): attach(), autoScroll(), begin(), DragElement, DragSource, findTarget(), finish(), perform() (+4 more)

### Community 111 - "Roadmap"
Cohesion: 0.09
Nodes (15): BoardList, CalendarController, {closure#1}(), Calendar, Bedienung, Danach, Galaxie, Grundlagen (+7 more)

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

### Community 121 - "PasskeyRegister.vue"
Cohesion: 0.22
Nodes (6): @laravel/passkeys@^0.2.0, @laravel/passkeys, emit, name, { register, isLoading, error, isSupported }, showForm

### Community 124 - "MarkdownNoteTest.php"
Cohesion: 0.10
Nodes (6): CreateNote, {closure#11}(), {closure#5}(), {closure#8}(), {closure#9}(), markdownNote()

### Community 125 - "NoteTypeTest.php"
Cohesion: 0.14
Nodes (5): {closure#5}(), {closure#6}(), {closure#8}(), {closure#9}(), person()

### Community 126 - "sendJson"
Cohesion: 0.20
Nodes (11): nextSpeed(), sendJson(), xsrfToken(), connect(), finishGesture(), onPointerDown(), onPointerUp(), openNote() (+3 more)

### Community 129 - "Regeln"
Cohesion: 0.15
Nodes (8): NotesFormat, Themes, Arbeitsweise, Befehle, CLAUDE.md – Notes, graphify, Regeln, Stack

### Community 130 - "vite.config.ts"
Cohesion: 0.15
Nodes (12): @inertiajs/vite@^3.0.0, laravel-vite-plugin@^3.0.0, @laravel/vite-plugin-wayfinder@^0.1.3, @tailwindcss/vite@^4.1.11, vite-plus@1.4.0, @vitejs/plugin-vue@^6.0.0, @inertiajs/vite, laravel-vite-plugin (+4 more)

### Community 134 - "AttachmentTest.php"
Cohesion: 0.17
Nodes (8): {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), {closure#7}(), {closure#8}(), officeFile(), upload()

### Community 155 - "FileBlockView.vue"
Cohesion: 0.15
Nodes (12): @tiptap/vue-3@3.33.1, @tiptap/vue-3, editable, failed, info, name, props, wide (+4 more)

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

### Community 160 - "galaxyLayout.ts"
Cohesion: 0.22
Nodes (12): advance(), buildLayout(), cloudRadius(), CORE_HOLE, FolderNode, kepler(), NoteNode, onOrbit() (+4 more)

### Community 162 - "Kalender"
Cohesion: 0.33
Nodes (5): Geburtstage, Kalender, Monat und Tag, Per Sprache oder über Claude, Termin anlegen

### Community 163 - "SheetContent.vue"
Cohesion: 0.22
Nodes (7): delegatedProps, emits, forwarded, props, SheetContentProps, delegatedProps, props

### Community 166 - "2026_12_08_000001_add_galaxy_board.php"
Cohesion: 0.40
Nodes (3): {closure#1}(), {closure#2}(), up()

### Community 167 - "resources_js_routes_notes_index"
Cohesion: 0.25
Nodes (4): creating, HIDDEN_ON, page, visible

### Community 169 - "App\Mcp\Tools\ListNotes"
Cohesion: 0.25
Nodes (4): {closure#4}(), LinkNotes, {closure#1}(), {closure#2}()

### Community 170 - "2026_12_06_000001_add_claude_permissions_and_remote_commands.php"
Cohesion: 0.33
Nodes (3): {closure#1}(), {closure#2}(), {closure#3}()

### Community 171 - "0001_01_01_000002_create_jobs_table.php"
Cohesion: 0.33
Nodes (3): {closure#1}(), {closure#2}(), {closure#3}()

### Community 179 - "WriteTool"
Cohesion: 0.25
Nodes (3): AttachFile, UpdateNote, WriteTool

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

## Knowledge Gaps
- **67 thin communities (<3 nodes) omitted from report** — run `graphify query` to explore isolated nodes.

## Suggested Questions
_Questions this graph is uniquely positioned to answer:_

- **Why does `Regeln` connect `Regeln` to `Folder`, `ParseVoiceCommand`, `Board`, `Attachment`, `workspace/Index.vue`, `Regeln`, `NotesKnowledge`, `galaxyLayout.ts`, `Controller`, `performStep`, `User`, `ServerTasks`, `WriteTool`, `App\Models\Folder`, `GalaxyScene`, `Illuminate\Http\Request`, `ParagraphReorder.vue`, `Note`, `Regeln`, `App\Models\Note`, `PerformVoiceAction`, `SystemTest.php`, `CommandPalette.vue`, `galaxyScene.ts`, `LinkPreview`, `ConnectorTest.php`, `Roadmap`, `FilePreview`?**
  _High betweenness centrality (0.446) - this node is a cross-community bridge._
- **Should `Folder` be split into smaller, more focused modules?**
  _Cohesion score 0.08906882591093117 - nodes in this community are weakly interconnected._
- **Why does `vue` connect `vue` to `reka-ui`, `button/index.ts`, `@lucide/vue`, `@vueuse/core`, `GalaxyView.vue`, `Edit.vue`, `EditorToolbar.vue`, `VoiceCommand.vue`, `useAppearance.ts`, `calendar/Index.vue`, `boards/Show.vue`, `FolderDialog.vue`, `SelectContent.vue`, `workspace/Index.vue`, `TwoFactorSetupModal.vue`, `types/index.ts`, `Sidebar.vue`, `FileBlockView.vue`, `notes/Index.vue`, `AlertError.vue`, `dependencies`, `Connector.vue`, `SheetContent.vue`, `resources_js_components_ui_button_index_button`, `AppSidebar.vue`, `resources_js_routes_notes_index`, `package.json`, `InputOTPSlot.vue`, `global.d.ts`, `SidebarProvider.vue`, `dialog/index.ts`, `NoteProperties.vue`, `SidebarMenuSkeleton.vue`, `System.vue`, `ParagraphReorder.vue`, `Welcome.vue`, `transfer/Index.vue`, `TooltipContent.vue`, `CommandPalette.vue`, `AppSidebar.vue`, `UserInfo.vue`, `AppSidebarLayout.vue`, `Heading.vue`, `dragMove.ts`, `AvatarFallback.vue`, `PasskeyRegister.vue`?**
  _High betweenness centrality (0.181) - this node is a cross-community bridge._
- **Should `ParseVoiceCommand` be split into smaller, more focused modules?**
  _Cohesion score 0.05207835642618251 - nodes in this community are weakly interconnected._
- **Why does `onAppCommand()` connect `CommandPalette.vue` to `Regeln`, `GalaxyView.vue`, `Edit.vue`, `workspace/Index.vue`, `notes/Index.vue`?**
  _High betweenness centrality (0.127) - this node is a cross-community bridge._
- **Should `Board` be split into smaller, more focused modules?**
  _Cohesion score 0.11491935483870967 - nodes in this community are weakly interconnected._
- **Should `reka-ui` be split into smaller, more focused modules?**
  _Cohesion score 0.04716981132075472 - nodes in this community are weakly interconnected._