# Graph Report - notes  (2026-12-01)

## Corpus Check
- 437 files · ~107,366 words
- Verdict: corpus is large enough that graph structure adds value.
- Unclassified: 31 file(s) not represented in the graph (top: (none) 17, .service 4, .conf 2)

## Summary
- 2801 nodes · 5651 edges · 187 communities (122 shown, 65 thin omitted)
- Extraction: 96% EXTRACTED · 4% INFERRED · 0% AMBIGUOUS · INFERRED: 203 edges (avg confidence: 0.87)
- Token cost: 0 input · 0 output

## Graph Freshness
- Built from commit: `98ff41de`
- Run `git rev-parse HEAD` and compare to check if the graph is stale.
- Run `graphify update .` after code changes (no API cost).

## Community Hubs (Navigation)
- Folder
- ParseVoiceCommand
- Board
- reka-ui
- Illuminate\Foundation\Http\FormRequest
- button/index.ts
- vue
- SystemTest.php
- @vueuse/core
- GalaxyView.vue
- Edit.vue
- Illuminate\Contracts\JsonSchema\JsonSchema
- EditorToolbar.vue
- VoiceCommand.vue
- useAppearance.ts
- DialogContent.vue
- boards/Show.vue
- Heading.vue
- FolderDialog.vue
- SelectContent.vue
- Illuminate\Http\Request
- @lucide/vue
- Illuminate\Database\Eloquent\Relations\BelongsTo
- NoteHtml
- ServerTasks
- vite.config.ts
- Sidebar.vue
- boardRouting.ts
- notes/Index.vue
- TwoFactorSetupModal.vue
- NotesKnowledge
- dependencies
- NoteList.vue
- Note
- User
- TransferTest.php
- with
- PasswordResetTest
- package.json
- InputOTPSlot.vue
- transfer/Index.vue
- Notes auf den Server bringen
- compilerOptions
- ImportNotes.php
- types/index.ts
- FolderTree.vue
- @inertiajs/vue3
- Illuminate\Database\Eloquent\Factories\Factory
- SidebarProvider.vue
- AppServiceProvider.php
- RegistrationTest.php
- AppSidebar.vue
- VoiceWriteTest.php
- GalaxyScene
- now
- TestCase
- ParagraphReorder.vue
- App\Http\Controllers\Transfer\TransferController
- dragMove.ts
- NoteController.php
- galaxyScene.ts
- Controller
- global.d.ts
- aliases
- App\Models\Folder
- Illuminate\Database\Schema\Blueprint
- Security.vue
- PerformVoiceAction
- ParseVoiceCommand.php
- System.vue
- NotesServerTest.php
- Sprachbefehle
- TooltipContent.vue
- Notizen schreiben
- Claude verbinden
- scripts
- AuthenticationTest
- performStep
- UserInfo.vue
- Pinwände
- composer.json
- require-dev
- updates
- devDependencies
- NotesServer.php
- Layout.vue
- Erste Schritte
- ConnectorTest.php
- WriteTool
- require
- Galaxie
- Konto und Sicherheit
- Ordner
- Illuminate\Support\Facades\Schema
- gridPath
- Inertia\Inertia
- WriteToolsTest.php
- App\Mcp\NotesKnowledge
- galaxyLayout.ts
- 0001_01_01_000000_create_users_table.php
- Administration
- config
- scripts
- Badge.vue
- 0001_01_01_000002_create_jobs_table.php
- save
- 2026_12_06_000001_add_claude_permissions_and_remote_commands.php
- install-server.sh
- psr-4
- laravel
- 0001_01_01_000001_create_cache_table.php
- Illuminate\Database\Migrations\Migration
- 2025_08_14_170933_add_two_factor_columns_to_users_table.php
- 2026_11_27_000001_add_is_admin_to_users_table.php
- 2026_11_30_000001_create_folders_and_notes_tables.php
- 2026_12_01_000001_add_custom_title_to_notes_table.php
- 2026_12_04_000001_create_oauth_auth_codes_table.php
- 2026_12_04_000002_create_oauth_access_tokens_table.php
- 2026_12_04_000004_create_oauth_clients_table.php
- choose
- 2026_12_05_000001_add_theme_to_users_table.php
- DatabaseSeeder.php
- useCurrentUrl.ts
- pnpm-workspace.yaml
- Button.vue
- SidebarMenuSkeleton.vue
- Import & Export
- Verschieben und Ordnen
- Suchen
- SecurityTest.php
- AppSidebarLayout.vue
- noteEditor.ts
- PerformVoiceAction.php
- remoteCommands.ts
- 2026_12_08_000001_add_galaxy_board.php
- @tiptap/pm
- Appearance.vue
- NavMain.vue
- app.ts
- PasskeyRegister.vue
- SheetContent.vue
- Regeln
- NavUser.vue
- AvatarFallback.vue
- clampScale
- SecurityTest
- .line
- 2026_12_04_000003_create_oauth_refresh_tokens_table.php
- Dialog.vue
- computeRoutes
- @fontsource/instrument-sans
- tailwindcss@^4.1.1
- tw-animate-css@^1.2.5
- vue-input-otp

## God Nodes (most connected - your core abstractions)
1. `vue` - 141 edges
2. `User` - 110 edges
3. `cn()` - 94 edges
4. `reka-ui` - 78 edges
5. `@inertiajs/vue3` - 59 edges
6. `Note` - 56 edges
7. `@lucide/vue` - 55 edges
8. `Folder` - 47 edges
9. `@vueuse/core` - 46 edges
10. `Board` - 42 edges

## Surprising Connections (you probably didn't know these)
- `Regeln` --references--> `NoteHtml`  [INFERRED]
  CLAUDE.md → app/Support/NoteHtml.php
- `Komfort` --references--> `NoteHtml`  [INFERRED]
  ROADMAP.md → app/Support/NoteHtml.php
- `Regeln` --references--> `paragraphGroups()`  [INFERRED]
  CLAUDE.md → resources/js/lib/noteEditor.ts
- `Regeln` --references--> `joinParagraphs()`  [INFERRED]
  CLAUDE.md → resources/js/lib/noteEditor.ts
- `Regeln` --references--> `SaveFolder`  [INFERRED]
  CLAUDE.md → app/Actions/Folders/SaveFolder.php

## Import Cycles
- 2-file cycle: `resources/js/components/ui/badge/Badge.vue -> resources/js/components/ui/badge/index.ts -> resources/js/components/ui/badge/Badge.vue`
- 2-file cycle: `resources/js/components/ui/alert/Alert.vue -> resources/js/components/ui/alert/index.ts -> resources/js/components/ui/alert/Alert.vue`
- 2-file cycle: `resources/js/components/ui/button/Button.vue -> resources/js/components/ui/button/index.ts -> resources/js/components/ui/button/Button.vue`
- 3-file cycle: `resources/js/components/ui/sidebar/SidebarMenuButton.vue -> resources/js/components/ui/sidebar/SidebarMenuButtonChild.vue -> resources/js/components/ui/sidebar/index.ts -> resources/js/components/ui/sidebar/SidebarMenuButton.vue`

## Communities (187 total, 65 thin omitted)

### Community 0 - "Folder"
Cohesion: 0.10
Nodes (13): {closure#1}(), DeleteFolder, SaveFolder, {closure#1}(), WrapInNewFolder, BoardList, {closure#2}(), {closure#3}() (+5 more)

### Community 2 - "Board"
Cohesion: 0.14
Nodes (8): {closure#5}(), {closure#1}(), BoardController, {closure#1}(), {closure#1}(), Board, BoardPolicy, {closure#26}()

### Community 3 - "reka-ui"
Cohesion: 0.04
Nodes (41): reka-ui, emits, forwarded, props, props, props, emits, forwarded (+33 more)

### Community 4 - "Illuminate\Foundation\Http\FormRequest"
Cohesion: 0.09
Nodes (7): PasswordValidationRules, BoardRequest, NoteRequest, WrapFolderRequest, PasswordUpdateRequest, ProfileDeleteRequest, TwoFactorAuthenticationRequest

### Community 5 - "button/index.ts"
Cohesion: 0.09
Nodes (12): Props, props, { verify, isLoading, error, isSupported }, inputRef, props, showPassword, Props, props (+4 more)

### Community 6 - "vue"
Cohesion: 0.04
Nodes (53): vue, props, props, props, props, props, props, props (+45 more)

### Community 7 - "SystemTest.php"
Cohesion: 0.08
Nodes (6): CreateNewUser, ProfileValidationRules, {closure#2}(), {closure#5}(), {closure#12}(), {closure#14}()

### Community 8 - "@vueuse/core"
Cohesion: 0.05
Nodes (33): @vueuse/core, emits, modelValue, props, delegatedProps, props, navigationMenuTriggerStyle, delegatedProps (+25 more)

### Community 9 - "GalaxyView.vue"
Cohesion: 0.05
Nodes (34): autoRotate, bornAfter(), card, collapsed, container, dayLabel(), failed, firstDay (+26 more)

### Community 10 - "Edit.vue"
Cohesion: 0.05
Nodes (42): fetchLinkPreview(), firstUrl(), LinkPreview, loneUrl(), editorText(), cleanTitle(), firstLine(), addLinkPreview() (+34 more)

### Community 11 - "Illuminate\Contracts\JsonSchema\JsonSchema"
Cohesion: 0.14
Nodes (9): CreateNote, DeleteNote, GetBoard, GetNote, {closure#1}(), ListBoards, ListFolders, ListNotes (+1 more)

### Community 12 - "EditorToolbar.vue"
Cohesion: 0.07
Nodes (30): checklist, copySelection(), cursorPlaced, dictating, emit, formatButtons, formatOpen, insertDictated() (+22 more)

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
Cohesion: 0.07
Nodes (30): backHref, BoardLink, byId, Card, cards, confirmDelete, connect(), deleting (+22 more)

### Community 17 - "Heading.vue"
Cohesion: 0.11
Nodes (12): Props, Chapter, props, query, results, snippet(), terms, ChapterLink (+4 more)

### Community 18 - "FolderDialog.vue"
Cohesion: 0.07
Nodes (29): formAction, open, props, emit, open, passwordInput, color, customColor (+21 more)

### Community 19 - "SelectContent.vue"
Cohesion: 0.06
Nodes (19): emits, forwarded, props, delegatedProps, emits, forwarded, props, props (+11 more)

### Community 20 - "Illuminate\Http\Request"
Cohesion: 0.07
Nodes (17): RemoteController, EnsureAdmin, HandleAppearance, {closure#2}(), HandleInertiaRequests, IntendedRedirect, {closure#1}(), {closure#10}() (+9 more)

### Community 21 - "@lucide/vue"
Cohesion: 0.07
Nodes (20): @lucide/vue, delegatedProps, emits, forwarded, props, delegatedProps, emits, forwarded (+12 more)

### Community 22 - "Illuminate\Database\Eloquent\Relations\BelongsTo"
Cohesion: 0.14
Nodes (3): {closure#1}(), BoardNote, RemoteCommand

### Community 23 - "NoteHtml"
Cohesion: 0.06
Nodes (25): {closure#1}(), {closure#1}(), LinkPreview, NoteHtml, {closure#2}(), Galaxie, Grundlagen, Komfort (+17 more)

### Community 24 - "ServerTasks"
Cohesion: 0.15
Nodes (3): SystemController, ServerTasks, {closure#1}()

### Community 25 - "vite.config.ts"
Cohesion: 0.15
Nodes (12): @inertiajs/vite@^3.0.0, laravel-vite-plugin@^3.0.0, @laravel/vite-plugin-wayfinder@^0.1.3, @tailwindcss/vite@^4.1.11, vite-plus@1.4.0, @vitejs/plugin-vue@^6.0.0, @inertiajs/vite, laravel-vite-plugin (+4 more)

### Community 26 - "Sidebar.vue"
Cohesion: 0.09
Nodes (15): emits, forwarded, props, props, delegatedProps, props, props, props (+7 more)

### Community 27 - "boardRouting.ts"
Cohesion: 0.13
Nodes (25): anchor(), Bezier, bezierAt(), catmullRom(), center(), densify(), hits(), inflate() (+17 more)

### Community 28 - "notes/Index.vue"
Cohesion: 0.07
Nodes (18): backDropKey, backHref, backLabel, boardDialog, confirmDelete, creating, deleting, folderDialog (+10 more)

### Community 30 - "TwoFactorSetupModal.vue"
Cohesion: 0.07
Nodes (16): Props, props, uniqueErrors, code, { copy, copied }, isOpen, modalConfig, pinInputContainerRef (+8 more)

### Community 33 - "dependencies"
Cohesion: 0.08
Nodes (24): dependencies, class-variance-authority@^0.7.1, clsx@^2.1.1, @fontsource-variable/bricolage-grotesque@^5.3.0, @inertiajs/vue3@^3.0.0, @laravel/passkeys@^0.2.0, @lucide/vue@^1.17.0, reka-ui@^2.9.8 (+16 more)

### Community 34 - "NoteList.vue"
Cohesion: 0.12
Nodes (12): creating, HIDDEN_ON, page, visible, formatListDate(), formatLongDate(), long, short (+4 more)

### Community 35 - "Note"
Cohesion: 0.09
Nodes (9): {closure#2}(), {closure#1}(), {closure#4}(), {closure#2}(), Note, NotePolicy, NoteLinks, {closure#1}() (+1 more)

### Community 36 - "User"
Cohesion: 0.12
Nodes (4): RemoteControl, {closure#1}(), User, FolderPolicy

### Community 37 - "TransferTest.php"
Cohesion: 0.19
Nodes (12): {closure#10}(), {closure#11}(), {closure#13}(), {closure#14}(), {closure#3}(), {closure#4}(), {closure#6}(), {closure#7}() (+4 more)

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

### Community 46 - "types/index.ts"
Cohesion: 0.17
Nodes (3): Props, { breadcrumbs = [] }, BreadcrumbItem

### Community 47 - "FolderTree.vue"
Cohesion: 0.16
Nodes (8): blockers(), expanded, page, props, descendantIds(), folderDropBlockers(), FolderNode, subfolderBlockers()

### Community 48 - "@inertiajs/vue3"
Cohesion: 0.07
Nodes (15): @inertiajs/vue3, Props, { hasSetupData, clearTwoFactorAuthData }, showSetupModal, isRecoveryCodesVisible, recoveryCodeSectionRef, { recoveryCodesList, fetchRecoveryCodes, errors }, errors (+7 more)

### Community 49 - "Illuminate\Database\Eloquent\Factories\Factory"
Cohesion: 0.09
Nodes (5): BoardFactory, FolderFactory, NoteFactory, {closure#2}(), UserFactory

### Community 50 - "SidebarProvider.vue"
Cohesion: 0.15
Nodes (16): stop, emits, isMobile, open, openMobile, props, setOpen(), setOpenMobile() (+8 more)

### Community 51 - "AppServiceProvider.php"
Cohesion: 0.15
Nodes (3): AppServiceProvider, {closure#1}(), FortifyServiceProvider

### Community 53 - "AppSidebar.vue"
Cohesion: 0.15
Nodes (7): activeId, activePath, isAdmin, { isCurrentUrl, isCurrentOrParentUrl }, page, { setOpenMobile }, showFolderDialog

### Community 54 - "VoiceWriteTest.php"
Cohesion: 0.32
Nodes (15): {closure#1}(), {closure#10}(), {closure#11}(), {closure#12}(), {closure#13}(), {closure#2}(), {closure#3}(), {closure#4}() (+7 more)

### Community 57 - "now"
Cohesion: 0.17
Nodes (3): {closure#1}(), {closure#2}(), EmailVerificationTest

### Community 58 - "TestCase"
Cohesion: 0.15
Nodes (4): PasswordConfirmationTest, ExampleTest, ProfileUpdateTest, TestCase

### Community 59 - "ParagraphReorder.vue"
Cohesion: 0.15
Nodes (15): autoScroll(), changed, draggingKey, emit, { groups, gaps }, Item, items, list (+7 more)

### Community 62 - "dragMove.ts"
Cohesion: 0.26
Nodes (12): attach(), autoScroll(), begin(), DragElement, DragSource, findTarget(), finish(), perform() (+4 more)

### Community 63 - "NoteController.php"
Cohesion: 0.11
Nodes (7): GalaxyController, LinkPreviewController, {closure#10}(), {closure#5}(), {closure#8}(), {closure#9}(), ShareController

### Community 64 - "galaxyScene.ts"
Cohesion: 0.18
Nodes (8): DEFAULT_FOLDER_COLOR, FOLDER_COLORS, ageGlow(), GalaxyLayout, BOARD_STRING, GALAXY_STRING, Pick, StarLayer

### Community 65 - "Controller"
Cohesion: 0.08
Nodes (8): Controller, NoteController, {closure#1}(), ConnectorController, ProfileController, SecurityController, ThemeController, ProfileUpdateRequest

### Community 66 - "global.d.ts"
Cohesion: 0.13
Nodes (14): @inertiajs/core, InertiaConfig, vite/client, ImportMeta, ImportMetaEnv, vue, ComponentCustomProperties, GlobalDirectives (+6 more)

### Community 67 - "aliases"
Cohesion: 0.12
Nodes (15): aliases, components, composables, lib, ui, utils, iconLibrary, $schema (+7 more)

### Community 68 - "App\Models\Folder"
Cohesion: 0.11
Nodes (17): {closure#3}(), {closure#4}(), {closure#6}(), {closure#7}(), {closure#8}(), {closure#9}(), {closure#1}(), {closure#2}() (+9 more)

### Community 69 - "Illuminate\Database\Schema\Blueprint"
Cohesion: 0.20
Nodes (7): {closure#1}(), {closure#3}(), {closure#5}(), {closure#6}(), {closure#1}(), {closure#2}(), {closure#3}()

### Community 70 - "Security.vue"
Cohesion: 0.12
Nodes (8): Props, Props, Props, props, Auth, Passkey, TwoFactorConfigContent, User

### Community 72 - "ParseVoiceCommand.php"
Cohesion: 0.12
Nodes (5): {closure#1}(), {closure#2}(), {closure#5}(), {closure#6}(), {closure#7}()

### Community 73 - "System.vue"
Cohesion: 0.12
Nodes (8): busy, data, Payload, percent, props, savingRegistration, stateLabel, UpdateStatus

### Community 74 - "NotesServerTest.php"
Cohesion: 0.19
Nodes (7): audiNotes(), {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), {closure#6}()

### Community 75 - "Sprachbefehle"
Cohesion: 0.17
Nodes (11): Anlegen, schreiben und ändern, Auch über Claude, Datenschutz, Diktieren in einer Notiz, Gut zu wissen, Mehrere Befehle in einem Satz, Nur in der Galaxie, So geht's (+3 more)

### Community 76 - "TooltipContent.vue"
Cohesion: 0.10
Nodes (12): delegatedProps, { isMobile, state }, props, emits, forwarded, props, delegatedProps, emits (+4 more)

### Community 77 - "Notizen schreiben"
Cohesion: 0.12
Nodes (15): Absätze umsortieren, Anheften, Automatisches Speichern, Checklisten, Formatieren, Links mit Vorschau, Notizen schreiben, Notizen verknüpfen ([[…]]) (+7 more)

### Community 78 - "Claude verbinden"
Cohesion: 0.20
Nodes (9): Claude verbinden, Die Werkzeuge im Überblick, Einrichten, In der offenen App zeigen, Notizen verbinden lassen, Sicherheit, Verbindung trennen, Was Claude darf (+1 more)

### Community 79 - "scripts"
Cohesion: 0.15
Nodes (13): scripts, ci:check, dev, lint, lint:check, post-autoload-dump, post-create-project-cmd, post-root-package-install (+5 more)

### Community 82 - "performStep"
Cohesion: 0.22
Nodes (18): cancel(), choose(), collapse(), confirmPending(), done(), failed(), performStep(), pickChoice() (+10 more)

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

### Community 88 - "devDependencies"
Cohesion: 0.15
Nodes (13): devDependencies, concurrently@^10.0.3, @types/node@^22.13.5, @types/three@0.187.0, typescript@^5.2.2, vite@npm:@voidzero-dev/vite-plus-core@1.4.0, vue-tsc@^3.3.13, concurrently (+5 more)

### Community 89 - "NotesServer.php"
Cohesion: 0.12
Nodes (5): NotesServer, UpdateFolder, {closure#1}(), {closure#3}(), {closure#6}()

### Community 90 - "Layout.vue"
Cohesion: 0.08
Nodes (9): Props, { isCurrentOrParentUrl }, sidebarNavItems, App, busy, copied, disconnecting, props (+1 more)

### Community 91 - "Erste Schritte"
Cohesion: 0.29
Nodes (6): Als App auf den Home-Bildschirm, Anmelden, Die erste Notiz, Die Seitenleiste, Die Startseite, Erste Schritte

### Community 92 - "ConnectorTest.php"
Cohesion: 0.23
Nodes (4): {closure#1}(), {closure#3}(), {closure#5}(), connectedClient()

### Community 93 - "WriteTool"
Cohesion: 0.20
Nodes (3): CreateFolder, DeleteFolder, WriteTool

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
Cohesion: 0.29
Nodes (6): Anlegen, Löschen, Name und Farbe, Ordner, Unterordner, Zählung

### Community 100 - "Inertia\Inertia"
Cohesion: 0.21
Nodes (3): LoadHandbook, HelpController, GET /()

### Community 101 - "WriteToolsTest.php"
Cohesion: 0.19
Nodes (8): UpdateNote, {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), {closure#6}(), {closure#7}(), writer()

### Community 103 - "galaxyLayout.ts"
Cohesion: 0.18
Nodes (11): buildLayout(), FolderNode, GalaxyFolder, GalaxyNote, NoteNode, RING_GAP, savedGalaxyView, seeded() (+3 more)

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

### Community 108 - "Badge.vue"
Cohesion: 0.16
Nodes (10): class-variance-authority, props, props, props, alertVariants, AlertVariants, delegatedProps, props (+2 more)

### Community 109 - "0001_01_01_000002_create_jobs_table.php"
Cohesion: 0.33
Nodes (3): {closure#1}(), {closure#2}(), {closure#3}()

### Community 110 - "save"
Cohesion: 0.22
Nodes (12): vue-sonner@^2.0.0, vue-sonner, sendJson(), xsrfToken(), dirty(), moveTo(), onBeforeUnload(), onHidden() (+4 more)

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

### Community 125 - "choose"
Cohesion: 0.22
Nodes (9): choose(), expandTo(), jump(), onFullscreenKey(), onPointerUp(), overview(), setFullscreen(), stopCommands (+1 more)

### Community 128 - "useCurrentUrl.ts"
Cohesion: 0.33
Nodes (8): currentUrlReactive, page, useCurrentUrl(), isCurrentOrParentUrl(), isCurrentUrl(), whenCurrentUrl(), UseCurrentUrlReturn, toUrl()

### Community 134 - "Button.vue"
Cohesion: 0.50
Nodes (4): Props, props, buttonVariants, ButtonVariants

### Community 155 - "SidebarMenuSkeleton.vue"
Cohesion: 0.25
Nodes (4): props, width, props, SkeletonProps

### Community 156 - "Import & Export"
Cohesion: 0.40
Nodes (4): Dateiformat, Exportieren, Import & Export, Importieren

### Community 157 - "Verschieben und Ordnen"
Cohesion: 0.40
Nodes (4): Drag & Drop, Verschieben-Dialog, Verschieben und Ordnen, Überordner erstellen

### Community 159 - "SecurityTest.php"
Cohesion: 0.39
Nodes (4): {closure#1}(), {closure#1}(), {closure#1}(), {closure#2}()

### Community 161 - "AppSidebarLayout.vue"
Cohesion: 0.15
Nodes (6): className, Props, props, Props, Props, AppVariant

### Community 162 - "noteEditor.ts"
Cohesion: 0.18
Nodes (13): Checklist, isBlankNode(), joinParagraphs(), noteExtensions(), NoteLink, paragraphAround(), ParagraphGroups, paragraphGroups() (+5 more)

### Community 165 - "remoteCommands.ts"
Cohesion: 0.14
Nodes (8): AppCommand, Handler, handlers, provideViewContext(), startRemotePolling(), poll(), ViewContext, waiting

### Community 166 - "2026_12_08_000001_add_galaxy_board.php"
Cohesion: 0.40
Nodes (3): {closure#1}(), {closure#2}(), up()

### Community 168 - "Appearance.vue"
Cohesion: 0.26
Nodes (9): applyTheme(), initializeThemes(), isLightOnly(), ThemeId, THEMES, choose(), current, page (+1 more)

### Community 169 - "NavMain.vue"
Cohesion: 0.25
Nodes (3): Props, { isCurrentUrl }, NavItem

### Community 170 - "app.ts"
Cohesion: 0.28
Nodes (5): { title = '', description = '' }, initializeFlashToast(), Appearance, FlashToast, ResolvedAppearance

### Community 171 - "PasskeyRegister.vue"
Cohesion: 0.25
Nodes (5): @laravel/passkeys, emit, name, { register, isLoading, error, isSupported }, showForm

### Community 172 - "SheetContent.vue"
Cohesion: 0.22
Nodes (7): delegatedProps, emits, forwarded, props, SheetContentProps, delegatedProps, props

### Community 173 - "Regeln"
Cohesion: 0.17
Nodes (8): NotesFormat, Themes, Arbeitsweise, Befehle, CLAUDE.md – Notes, graphify, Regeln, Stack

### Community 174 - "NavUser.vue"
Cohesion: 0.25
Nodes (3): { isMobile, state }, page, user

### Community 175 - "AvatarFallback.vue"
Cohesion: 0.25
Nodes (4): props, delegatedProps, props, props

### Community 176 - "clampScale"
Cohesion: 0.25
Nodes (8): bringToFront(), clampScale(), fit(), onPointerMove(), onWheel(), toWorld(), zoomAt(), zoomButton()

### Community 178 - ".line"
Cohesion: 0.40
Nodes (3): {closure#4}(), {closure#1}(), {closure#2}()

### Community 181 - "Dialog.vue"
Cohesion: 0.50
Nodes (3): emits, forwarded, props

### Community 182 - "computeRoutes"
Cohesion: 0.67
Nodes (3): computeRoutes(), rectOf(), scheduleRoutes()

## Knowledge Gaps
- **65 thin communities (<3 nodes) omitted from report** — run `graphify query` to explore isolated nodes.

## Suggested Questions
_Questions this graph is uniquely positioned to answer:_

- **Why does `Regeln` connect `Regeln` to `Folder`, `ParseVoiceCommand`, `Board`, `SystemTest.php`, `NoteHtml`, `ServerTasks`, `NotesKnowledge`, `noteEditor.ts`, `Note`, `User`, `remoteCommands.ts`, `GalaxyScene`, `NoteController.php`, `galaxyScene.ts`, `PerformVoiceAction`, `performStep`, `WriteTool`, `App\Mcp\NotesKnowledge`, `galaxyLayout.ts`?**
  _High betweenness centrality (0.427) - this node is a cross-community bridge._
- **Should `Folder` be split into smaller, more focused modules?**
  _Cohesion score 0.0951219512195122 - nodes in this community are weakly interconnected._
- **Why does `vue` connect `vue` to `useCurrentUrl.ts`, `reka-ui`, `button/index.ts`, `Button.vue`, `@vueuse/core`, `GalaxyView.vue`, `Edit.vue`, `EditorToolbar.vue`, `VoiceCommand.vue`, `useAppearance.ts`, `DialogContent.vue`, `boards/Show.vue`, `Heading.vue`, `FolderDialog.vue`, `SelectContent.vue`, `@lucide/vue`, `Sidebar.vue`, `SidebarMenuSkeleton.vue`, `notes/Index.vue`, `TwoFactorSetupModal.vue`, `dependencies`, `AppSidebarLayout.vue`, `NoteList.vue`, `package.json`, `InputOTPSlot.vue`, `Appearance.vue`, `PasskeyRegister.vue`, `SheetContent.vue`, `transfer/Index.vue`, `NavUser.vue`, `FolderTree.vue`, `@inertiajs/vue3`, `AvatarFallback.vue`, `SidebarProvider.vue`, `AppSidebar.vue`, `ParagraphReorder.vue`, `dragMove.ts`, `global.d.ts`, `System.vue`, `TooltipContent.vue`, `UserInfo.vue`, `Layout.vue`, `galaxyLayout.ts`, `Badge.vue`?**
  _High betweenness centrality (0.219) - this node is a cross-community bridge._
- **Should `Board` be split into smaller, more focused modules?**
  _Cohesion score 0.1402116402116402 - nodes in this community are weakly interconnected._
- **Why does `onAppCommand()` connect `galaxyLayout.ts` to `remoteCommands.ts`, `GalaxyView.vue`, `Edit.vue`, `Regeln`, `notes/Index.vue`?**
  _High betweenness centrality (0.156) - this node is a cross-community bridge._
- **Should `reka-ui` be split into smaller, more focused modules?**
  _Cohesion score 0.04295220810647308 - nodes in this community are weakly interconnected._
- **Should `Illuminate\Foundation\Http\FormRequest` be split into smaller, more focused modules?**
  _Cohesion score 0.08912655971479501 - nodes in this community are weakly interconnected._