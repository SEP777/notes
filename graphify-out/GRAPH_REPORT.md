# Graph Report - notes  (2026-12-01)

## Corpus Check
- 432 files · ~102,145 words
- Verdict: corpus is large enough that graph structure adds value.
- Unclassified: 31 file(s) not represented in the graph (top: (none) 17, .service 4, .conf 2)

## Summary
- 2715 nodes · 5475 edges · 168 communities (109 shown, 59 thin omitted)
- Extraction: 97% EXTRACTED · 3% INFERRED · 0% AMBIGUOUS · INFERRED: 183 edges (avg confidence: 0.87)
- Token cost: 0 input · 0 output

## Graph Freshness
- Built from commit: `032b8098`
- Run `git rev-parse HEAD` and compare to check if the graph is stale.
- Run `graphify update .` after code changes (no API cost).

## Community Hubs (Navigation)
- Folder
- ParseVoiceCommand
- Board
- reka-ui
- Illuminate\Foundation\Http\FormRequest
- Login.vue
- vue
- Illuminate\Http\Request
- @vueuse/core
- GalaxyView.vue
- Edit.vue
- NotesKnowledge
- EditorToolbar.vue
- VoiceCommand.vue
- useAppearance.ts
- lib/utils.ts
- boards/Show.vue
- Folder
- FolderDialog.vue
- SelectContent.vue
- Inertia\Response
- @lucide/vue
- BoardController.php
- NoteHtml
- ParseVoiceCommand.php
- vite.config.ts
- Sidebar.vue
- boardRouting.ts
- notes/Index.vue
- TwoFactorSetupModal.vue
- Controller
- dependencies
- Connector.vue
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
- App\Http\Controllers\Transfer\TransferController
- AppSidebarLayout.vue
- performStep
- @inertiajs/vue3
- Illuminate\Database\Eloquent\Factories\Factory
- SidebarProvider.vue
- SystemTest.php
- AppSidebar.vue
- VoiceWriteTest.php
- GalaxyScene
- now
- TestCase
- ParagraphReorder.vue
- App\Models\Folder
- remoteCommands.ts
- dragMove.ts
- bootstrap/app.php
- galaxyScene.ts
- Inertia\Response
- Breadcrumbs.vue
- aliases
- Illuminate\Database\Schema\Blueprint
- Security.vue
- PerformVoiceAction
- RegistrationTest
- System.vue
- Alert.vue
- Sprachbefehle
- TooltipContent.vue
- Notizen schreiben
- Claude verbinden
- scripts
- AuthenticationTest
- NoteList.vue
- UserInfo.vue
- Pinwände
- composer.json
- require-dev
- updates
- devDependencies
- ProfileUpdateTest
- AvatarFallback.vue
- Erste Schritte
- ConnectorTest.php
- DialogContent.vue
- require
- Galaxie
- Konto und Sicherheit
- Ordner
- Illuminate\Database\Migrations\Migration
- gridPath
- Collapsible.vue
- SidebarMenuSkeleton.vue
- linkPreview.ts
- galaxy/Index.vue
- 0001_01_01_000000_create_users_table.php
- Administration
- config
- scripts
- SheetContent.vue
- 0001_01_01_000002_create_jobs_table.php
- BoardRequest
- 2026_12_06_000001_add_claude_permissions_and_remote_commands.php
- install-server.sh
- psr-4
- laravel
- 0001_01_01_000001_create_cache_table.php
- Illuminate\Support\Facades\Schema
- 2025_08_14_170933_add_two_factor_columns_to_users_table.php
- 2026_11_27_000001_add_is_admin_to_users_table.php
- 2026_11_30_000001_create_folders_and_notes_tables.php
- 2026_12_01_000001_add_custom_title_to_notes_table.php
- 2026_12_04_000001_create_oauth_auth_codes_table.php
- 2026_12_04_000002_create_oauth_access_tokens_table.php
- 2026_12_04_000004_create_oauth_clients_table.php
- 2026_12_04_000005_create_oauth_device_codes_table.php
- 2026_12_05_000001_add_theme_to_users_table.php
- DatabaseSeeder.php
- InputOTP.vue
- clsx
- pnpm-workspace.yaml
- PasswordResetTest.php
- Button.vue
- Dialog.vue
- Import & Export
- Verschieben und Ordnen
- Suchen
- SecurityTest.php
- InputOTPGroup.vue
- PerformVoiceAction.php
- clampScale
- QuickNote.vue
- Heading.vue
- Illuminate\Database\Eloquent\Relations\BelongsTo
- computeRoutes

## God Nodes (most connected - your core abstractions)
1. `vue` - 141 edges
2. `User` - 103 edges
3. `cn()` - 94 edges
4. `reka-ui` - 78 edges
5. `Folder` - 60 edges
6. `@inertiajs/vue3` - 59 edges
7. `@lucide/vue` - 55 edges
8. `Note` - 52 edges
9. `@vueuse/core` - 46 edges
10. `NotesKnowledge` - 38 edges

## Surprising Connections (you probably didn't know these)
- `Regeln` --references--> `SaveFolder`  [INFERRED]
  CLAUDE.md → app/Actions/Folders/SaveFolder.php
- `Regeln` --references--> `ParseVoiceCommand`  [INFERRED]
  CLAUDE.md → app/Actions/Remote/ParseVoiceCommand.php
- `Regeln` --references--> `PerformVoiceAction`  [INFERRED]
  CLAUDE.md → app/Actions/Remote/PerformVoiceAction.php
- `Regeln` --references--> `RemoteControl`  [INFERRED]
  CLAUDE.md → app/Actions/Remote/RemoteControl.php
- `Regeln` --references--> `NotesFormat`  [INFERRED]
  CLAUDE.md → app/Actions/Transfer/NotesFormat.php

## Import Cycles
- 2-file cycle: `resources/js/components/ui/badge/Badge.vue -> resources/js/components/ui/badge/index.ts -> resources/js/components/ui/badge/Badge.vue`
- 2-file cycle: `resources/js/components/ui/alert/Alert.vue -> resources/js/components/ui/alert/index.ts -> resources/js/components/ui/alert/Alert.vue`
- 2-file cycle: `resources/js/components/ui/button/Button.vue -> resources/js/components/ui/button/index.ts -> resources/js/components/ui/button/Button.vue`
- 3-file cycle: `resources/js/components/ui/sidebar/SidebarMenuButton.vue -> resources/js/components/ui/sidebar/SidebarMenuButtonChild.vue -> resources/js/components/ui/sidebar/index.ts -> resources/js/components/ui/sidebar/SidebarMenuButton.vue`

## Communities (168 total, 59 thin omitted)

### Community 0 - "Folder"
Cohesion: 0.13
Nodes (8): DeleteFolder, SaveFolder, WrapInNewFolder, {closure#2}(), {closure#3}(), FolderController, FolderRequest, WrapFolderRequest

### Community 2 - "Board"
Cohesion: 0.16
Nodes (7): {closure#4}(), {closure#1}(), BoardController, {closure#1}(), {closure#1}(), Board, BoardPolicy

### Community 3 - "reka-ui"
Cohesion: 0.05
Nodes (36): reka-ui, emits, forwarded, props, delegatedProps, emits, forwarded, props (+28 more)

### Community 4 - "Illuminate\Foundation\Http\FormRequest"
Cohesion: 0.09
Nodes (8): CreateNewUser, ResetUserPassword, PasswordValidationRules, SecurityController, NoteRequest, PasswordUpdateRequest, ProfileDeleteRequest, TwoFactorAuthenticationRequest

### Community 5 - "Login.vue"
Cohesion: 0.06
Nodes (20): @laravel/passkeys, emit, name, { register, isLoading, error, isSupported }, showForm, Props, props, { verify, isLoading, error, isSupported } (+12 more)

### Community 6 - "vue"
Cohesion: 0.05
Nodes (29): vue, sidebarMenuButtonVariants, SidebarMenuButtonVariants, props, props, props, props, props (+21 more)

### Community 7 - "Illuminate\Http\Request"
Cohesion: 0.08
Nodes (15): RemoteController, ConnectorController, {closure#2}(), HandleInertiaRequests, {closure#1}(), {closure#10}(), {closure#2}(), {closure#3}() (+7 more)

### Community 8 - "@vueuse/core"
Cohesion: 0.05
Nodes (35): class-variance-authority, @vueuse/core, delegatedProps, props, badgeVariants, BadgeVariants, delegatedProps, props (+27 more)

### Community 9 - "GalaxyView.vue"
Cohesion: 0.05
Nodes (43): autoRotate, bornAfter(), card, choose(), collapsed, container, dayLabel(), expandTo() (+35 more)

### Community 10 - "Edit.vue"
Cohesion: 0.06
Nodes (39): sendJson(), xsrfToken(), editorText(), cleanTitle(), firstLine(), boardHref, body, confirmDelete (+31 more)

### Community 11 - "NotesKnowledge"
Cohesion: 0.05
Nodes (33): NotesKnowledge, NotesServer, CreateFolder, CreateNote, DeleteFolder, DeleteNote, {closure#4}(), GetBoard (+25 more)

### Community 12 - "EditorToolbar.vue"
Cohesion: 0.08
Nodes (25): copySelection(), cursorPlaced, dictating, emit, formatButtons, formatOpen, insertDictated(), justCopied (+17 more)

### Community 13 - "VoiceCommand.vue"
Cohesion: 0.08
Nodes (31): busy, canListen, Choice, choices, close(), expanded, flash, focusInput() (+23 more)

### Community 14 - "useAppearance.ts"
Cohesion: 0.09
Nodes (28): { appearance, updateAppearance }, tabs, appearance, getStoredAppearance(), handleSystemThemeChange(), initializeTheme(), LIGHT_ONLY_THEMES, mediaQuery() (+20 more)

### Community 15 - "lib/utils.ts"
Cohesion: 0.06
Nodes (29): props, props, props, props, props, props, props, props (+21 more)

### Community 16 - "boards/Show.vue"
Cohesion: 0.07
Nodes (30): backHref, BoardLink, byId, Card, cards, confirmDelete, connect(), deleting (+22 more)

### Community 17 - "Folder"
Cohesion: 0.10
Nodes (13): {closure#1}(), {closure#1}(), NotesFormat, {closure#2}(), Folder, FolderPolicy, Arbeitsweise, Befehle (+5 more)

### Community 18 - "FolderDialog.vue"
Cohesion: 0.07
Nodes (33): formAction, open, props, emit, open, passwordInput, color, customColor (+25 more)

### Community 19 - "SelectContent.vue"
Cohesion: 0.06
Nodes (22): emits, forwarded, props, delegatedProps, emits, forwarded, props, props (+14 more)

### Community 20 - "Inertia\Response"
Cohesion: 0.12
Nodes (4): BoardList, LinkPreviewController, NoteController, ShareController

### Community 21 - "@lucide/vue"
Cohesion: 0.07
Nodes (20): @lucide/vue, delegatedProps, emits, forwarded, props, delegatedProps, emits, forwarded (+12 more)

### Community 22 - "BoardController.php"
Cohesion: 0.13
Nodes (15): {closure#2}(), {closure#3}(), {closure#5}(), {closure#6}(), {closure#7}(), {closure#8}(), {closure#1}(), {closure#2}() (+7 more)

### Community 23 - "NoteHtml"
Cohesion: 0.06
Nodes (25): {closure#1}(), {closure#1}(), LinkPreview, NoteHtml, {closure#2}(), Galaxie, Grundlagen, Komfort (+17 more)

### Community 24 - "ParseVoiceCommand.php"
Cohesion: 0.12
Nodes (5): {closure#1}(), {closure#2}(), {closure#5}(), {closure#6}(), {closure#7}()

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
Cohesion: 0.04
Nodes (35): blockers(), expanded, page, props, Props, vDragMove, descendantIds(), folderDropBlockers() (+27 more)

### Community 30 - "TwoFactorSetupModal.vue"
Cohesion: 0.07
Nodes (16): Props, props, uniqueErrors, code, { copy, copied }, isOpen, modalConfig, pinInputContainerRef (+8 more)

### Community 32 - "Controller"
Cohesion: 0.12
Nodes (7): ProfileValidationRules, Controller, GalaxyController, ProfileController, ThemeController, ProfileUpdateRequest, Themes

### Community 33 - "dependencies"
Cohesion: 0.07
Nodes (28): dependencies, class-variance-authority@^0.7.1, @fontsource/instrument-sans@^5.3.0, @fontsource-variable/bricolage-grotesque@^5.3.0, @inertiajs/vue3@^3.0.0, @laravel/passkeys@^0.2.0, @lucide/vue@^1.17.0, reka-ui@^2.9.8 (+20 more)

### Community 34 - "Connector.vue"
Cohesion: 0.12
Nodes (11): vue-sonner@^2.0.0, vue-sonner, copyText(), moveTo(), App, busy, copied, copy() (+3 more)

### Community 35 - "Note"
Cohesion: 0.13
Nodes (7): {closure#2}(), {closure#1}(), {closure#4}(), Note, NotePolicy, {closure#1}(), {closure#2}()

### Community 37 - "TransferTest.php"
Cohesion: 0.21
Nodes (10): {closure#10}(), {closure#11}(), {closure#3}(), {closure#4}(), {closure#6}(), {closure#7}(), {closure#8}(), {closure#9}() (+2 more)

### Community 38 - "with"
Cohesion: 0.10
Nodes (20): runs-on, steps, jobs, ci, name, on, pull_request, push (+12 more)

### Community 40 - "package.json"
Cohesion: 0.13
Nodes (20): optionalDependencies, @laravel/multiplex@^0.4.1, lightningcss-linux-x64-gnu@^1.29.1, lightningcss-win32-x64-msvc@^1.29.1, @rollup/rollup-linux-x64-gnu@4.9.5, @rollup/rollup-win32-x64-msvc@4.9.5, @tailwindcss/oxide-linux-x64-gnu@^4.0.1, @tailwindcss/oxide-win32-x64-msvc@^4.0.1 (+12 more)

### Community 41 - "InputOTPSlot.vue"
Cohesion: 0.33
Nodes (5): context, delegatedProps, forwarded, props, slot

### Community 42 - "transfer/Index.vue"
Cohesion: 0.15
Nodes (10): tree, options, buildFolderTree(), flattenFolderTree(), exportUrl, fileInput, folderOptions, form (+2 more)

### Community 43 - "Notes auf den Server bringen"
Cohesion: 0.11
Nodes (16): 1. DNS, 2. Installationsskript auf den Server kopieren und starten, 3. Konto anlegen, Claude-Connector, Einmalig: Installation, Mikrofon für Sprachbefehle, Notes auf den Server bringen, PHP nach dem Update neu laden (einmalig nachziehen) (+8 more)

### Community 44 - "compilerOptions"
Cohesion: 0.10
Nodes (20): compilerOptions, allowJs, esModuleInterop, forceConsistentCasingInFileNames, isolatedModules, jsx, jsxImportSource, lib (+12 more)

### Community 45 - "App\Http\Controllers\Transfer\TransferController"
Cohesion: 0.20
Nodes (4): ExportNotes, {closure#2}(), ImportNotes, TransferController

### Community 46 - "AppSidebarLayout.vue"
Cohesion: 0.15
Nodes (6): className, Props, props, Props, Props, AppVariant

### Community 47 - "performStep"
Cohesion: 0.23
Nodes (17): cancel(), choose(), collapse(), confirmPending(), done(), failed(), performStep(), pickChoice() (+9 more)

### Community 48 - "@inertiajs/vue3"
Cohesion: 0.07
Nodes (18): @inertiajs/vue3, Props, { hasSetupData, clearTwoFactorAuthData }, Props, showSetupModal, isRecoveryCodesVisible, recoveryCodeSectionRef, { recoveryCodesList, fetchRecoveryCodes, errors } (+10 more)

### Community 49 - "Illuminate\Database\Eloquent\Factories\Factory"
Cohesion: 0.09
Nodes (5): BoardFactory, FolderFactory, NoteFactory, {closure#2}(), UserFactory

### Community 50 - "SidebarProvider.vue"
Cohesion: 0.15
Nodes (16): stop, emits, isMobile, open, openMobile, props, setOpen(), setOpenMobile() (+8 more)

### Community 51 - "SystemTest.php"
Cohesion: 0.06
Nodes (7): SystemController, AppServiceProvider, {closure#1}(), {closure#2}(), FortifyServiceProvider, ServerTasks, {closure#1}()

### Community 53 - "AppSidebar.vue"
Cohesion: 0.06
Nodes (23): activeId, activePath, isAdmin, { isCurrentUrl, isCurrentOrParentUrl }, page, { setOpenMobile }, showFolderDialog, Props (+15 more)

### Community 54 - "VoiceWriteTest.php"
Cohesion: 0.32
Nodes (15): {closure#1}(), {closure#10}(), {closure#11}(), {closure#12}(), {closure#13}(), {closure#2}(), {closure#3}(), {closure#4}() (+7 more)

### Community 57 - "now"
Cohesion: 0.17
Nodes (3): {closure#1}(), {closure#2}(), EmailVerificationTest

### Community 58 - "TestCase"
Cohesion: 0.22
Nodes (4): {closure#1}(), PasswordConfirmationTest, ExampleTest, TestCase

### Community 59 - "ParagraphReorder.vue"
Cohesion: 0.10
Nodes (26): @tiptap/core@3.33.1, @tiptap/core, autoScroll(), changed, draggingKey, emit, { groups, gaps }, Item (+18 more)

### Community 60 - "App\Models\Folder"
Cohesion: 0.09
Nodes (4): {closure#1}(), {closure#3}(), {closure#5}(), {closure#6}()

### Community 61 - "remoteCommands.ts"
Cohesion: 0.14
Nodes (8): AppCommand, Handler, handlers, provideViewContext(), startRemotePolling(), poll(), ViewContext, waiting

### Community 62 - "dragMove.ts"
Cohesion: 0.21
Nodes (13): attach(), cancelPress(), autoScroll(), begin(), DragElement, DragSource, findTarget(), finish() (+5 more)

### Community 63 - "bootstrap/app.php"
Cohesion: 0.10
Nodes (7): EnsureAdmin, HandleAppearance, IntendedRedirect, {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}()

### Community 64 - "galaxyScene.ts"
Cohesion: 0.19
Nodes (10): ageGlow(), buildLayout(), FolderNode, GalaxyLayout, NoteNode, RING_GAP, savedGalaxyView, seeded() (+2 more)

### Community 66 - "Breadcrumbs.vue"
Cohesion: 0.17
Nodes (3): Props, { breadcrumbs = [] }, BreadcrumbItem

### Community 67 - "aliases"
Cohesion: 0.12
Nodes (15): aliases, components, composables, lib, ui, utils, iconLibrary, $schema (+7 more)

### Community 69 - "Illuminate\Database\Schema\Blueprint"
Cohesion: 0.20
Nodes (7): {closure#1}(), {closure#3}(), {closure#5}(), {closure#6}(), {closure#1}(), {closure#2}(), {closure#3}()

### Community 70 - "Security.vue"
Cohesion: 0.12
Nodes (12): Props, Auth, Passkey, TwoFactorConfigContent, @inertiajs/core, InertiaConfig, vite/client, ImportMeta (+4 more)

### Community 73 - "System.vue"
Cohesion: 0.12
Nodes (8): busy, data, Payload, percent, props, savingRegistration, stateLabel, UpdateStatus

### Community 74 - "Alert.vue"
Cohesion: 0.28
Nodes (5): props, props, props, alertVariants, AlertVariants

### Community 75 - "Sprachbefehle"
Cohesion: 0.17
Nodes (11): Anlegen, schreiben und ändern, Auch über Claude, Datenschutz, Diktieren in einer Notiz, Gut zu wissen, Mehrere Befehle in einem Satz, Nur in der Galaxie, So geht's (+3 more)

### Community 76 - "TooltipContent.vue"
Cohesion: 0.14
Nodes (9): emits, forwarded, props, delegatedProps, emits, forwarded, props, props (+1 more)

### Community 77 - "Notizen schreiben"
Cohesion: 0.14
Nodes (13): Absätze umsortieren, Anheften, Automatisches Speichern, Formatieren, Links mit Vorschau, Notizen schreiben, Schnellnotiz (Eingang), Text (+5 more)

### Community 78 - "Claude verbinden"
Cohesion: 0.22
Nodes (8): Claude verbinden, Die Werkzeuge im Überblick, Einrichten, In der offenen App zeigen, Sicherheit, Verbindung trennen, Was Claude darf, Ändern und Löschen erlauben

### Community 79 - "scripts"
Cohesion: 0.15
Nodes (13): scripts, ci:check, dev, lint, lint:check, post-autoload-dump, post-create-project-cmd, post-root-package-install (+5 more)

### Community 82 - "NoteList.vue"
Cohesion: 0.22
Nodes (7): formatListDate(), formatLongDate(), long, short, startOfDay(), time, weekday

### Community 83 - "UserInfo.vue"
Cohesion: 0.19
Nodes (8): { getInitials }, Props, props, showAvatar, getInitial(), getInitials(), useInitials(), UseInitialsReturn

### Community 84 - "Pinwände"
Cohesion: 0.22
Nodes (8): Anlegen, Bewegen und Zoomen, Karten, Notiz von der Pinwand öffnen, Pinwände, Umbenennen und löschen, Verbinden, Welche Notizen erscheinen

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

### Community 90 - "AvatarFallback.vue"
Cohesion: 0.25
Nodes (4): props, delegatedProps, props, props

### Community 91 - "Erste Schritte"
Cohesion: 0.29
Nodes (6): Als App auf den Home-Bildschirm, Anmelden, Die erste Notiz, Die Seitenleiste, Die Startseite, Erste Schritte

### Community 92 - "ConnectorTest.php"
Cohesion: 0.15
Nodes (5): {closure#1}(), {closure#1}(), {closure#3}(), {closure#5}(), connectedClient()

### Community 93 - "DialogContent.vue"
Cohesion: 0.25
Nodes (6): delegatedProps, emits, forwarded, props, delegatedProps, props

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

### Community 100 - "Collapsible.vue"
Cohesion: 0.22
Nodes (5): emits, forwarded, props, props, props

### Community 101 - "SidebarMenuSkeleton.vue"
Cohesion: 0.25
Nodes (4): props, width, props, SkeletonProps

### Community 102 - "linkPreview.ts"
Cohesion: 0.29
Nodes (6): fetchLinkPreview(), firstUrl(), LinkPreview, loneUrl(), addLinkPreview(), editor

### Community 103 - "galaxy/Index.vue"
Cohesion: 0.29
Nodes (5): GalaxyFolder, GalaxyNote, onAppCommand(), props, version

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

### Community 108 - "SheetContent.vue"
Cohesion: 0.22
Nodes (7): delegatedProps, emits, forwarded, props, SheetContentProps, delegatedProps, props

### Community 109 - "0001_01_01_000002_create_jobs_table.php"
Cohesion: 0.33
Nodes (3): {closure#1}(), {closure#2}(), {closure#3}()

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

### Community 128 - "InputOTP.vue"
Cohesion: 0.40
Nodes (4): delegatedProps, emits, forwarded, props

### Community 130 - "clsx"
Cohesion: 0.33
Nodes (4): clsx@^2.1.1, tailwindcss@^4.1.1, clsx, tailwindcss

### Community 134 - "Button.vue"
Cohesion: 0.67
Nodes (3): Props, props, ButtonVariants

### Community 155 - "Dialog.vue"
Cohesion: 0.50
Nodes (3): emits, forwarded, props

### Community 156 - "Import & Export"
Cohesion: 0.40
Nodes (4): Dateiformat, Exportieren, Import & Export, Importieren

### Community 157 - "Verschieben und Ordnen"
Cohesion: 0.40
Nodes (4): Drag & Drop, Verschieben-Dialog, Verschieben und Ordnen, Überordner erstellen

### Community 159 - "SecurityTest.php"
Cohesion: 0.21
Nodes (4): {closure#1}(), {closure#1}(), {closure#2}(), SecurityTest

### Community 160 - "InputOTPGroup.vue"
Cohesion: 0.50
Nodes (3): delegatedProps, forwarded, props

### Community 166 - "clampScale"
Cohesion: 0.25
Nodes (8): bringToFront(), clampScale(), fit(), onPointerMove(), onWheel(), toWorld(), zoomAt(), zoomButton()

### Community 169 - "QuickNote.vue"
Cohesion: 0.29
Nodes (4): creating, HIDDEN_ON, page, visible

### Community 170 - "Heading.vue"
Cohesion: 0.21
Nodes (8): Props, Chapter, props, query, results, snippet(), terms, ChapterLink

### Community 177 - "computeRoutes"
Cohesion: 0.67
Nodes (3): computeRoutes(), rectOf(), scheduleRoutes()

## Knowledge Gaps
- **59 thin communities (<3 nodes) omitted from report** — run `graphify query` to explore isolated nodes.

## Suggested Questions
_Questions this graph is uniquely positioned to answer:_

- **Why does `Regeln` connect `Folder` to `Folder`, `ParseVoiceCommand`, `Board`, `Illuminate\Http\Request`, `NotesKnowledge`, `Inertia\Response`, `NoteHtml`, `Controller`, `Note`, `User`, `performStep`, `SystemTest.php`, `GalaxyScene`, `ParagraphReorder.vue`, `remoteCommands.ts`, `galaxyScene.ts`, `PerformVoiceAction`, `RegistrationTest`, `galaxy/Index.vue`?**
  _High betweenness centrality (0.421) - this node is a cross-community bridge._
- **Should `Folder` be split into smaller, more focused modules?**
  _Cohesion score 0.12535612535612536 - nodes in this community are weakly interconnected._
- **Why does `vue` connect `vue` to `InputOTP.vue`, `reka-ui`, `Login.vue`, `Button.vue`, `@vueuse/core`, `GalaxyView.vue`, `Edit.vue`, `EditorToolbar.vue`, `VoiceCommand.vue`, `useAppearance.ts`, `lib/utils.ts`, `boards/Show.vue`, `FolderDialog.vue`, `SelectContent.vue`, `@lucide/vue`, `Sidebar.vue`, `notes/Index.vue`, `TwoFactorSetupModal.vue`, `InputOTPGroup.vue`, `dependencies`, `Connector.vue`, `package.json`, `QuickNote.vue`, `InputOTPSlot.vue`, `Heading.vue`, `transfer/Index.vue`, `AppSidebarLayout.vue`, `@inertiajs/vue3`, `SidebarProvider.vue`, `AppSidebar.vue`, `ParagraphReorder.vue`, `dragMove.ts`, `Security.vue`, `System.vue`, `Alert.vue`, `TooltipContent.vue`, `UserInfo.vue`, `AvatarFallback.vue`, `DialogContent.vue`, `SidebarMenuSkeleton.vue`, `galaxy/Index.vue`, `SheetContent.vue`?**
  _High betweenness centrality (0.197) - this node is a cross-community bridge._
- **Should `reka-ui` be split into smaller, more focused modules?**
  _Cohesion score 0.05102040816326531 - nodes in this community are weakly interconnected._
- **Why does `User` connect `User` to `Folder`, `ParseVoiceCommand`, `Board`, `ThemeTest.php`, `Illuminate\Foundation\Http\FormRequest`, `PasswordResetTest.php`, `NotesKnowledge`, `Folder`, `BoardController.php`, `BoardTest.php`, `SecurityTest.php`, `NoteTest.php`, `PerformVoiceAction.php`, `Note`, `TransferTest.php`, `App\Http\Controllers\Transfer\TransferController`, `Illuminate\Database\Eloquent\Factories\Factory`, `Laravel\Fortify\Features`, `VoiceWriteTest.php`, `FolderTest.php`, `now`, `TestCase`, `Inertia\Response`, `PerformVoiceAction`, `HelpTest.php`, `ProfileUpdateTest`, `ConnectorTest.php`, `DatabaseSeeder.php`?**
  _High betweenness centrality (0.161) - this node is a cross-community bridge._
- **Should `Illuminate\Foundation\Http\FormRequest` be split into smaller, more focused modules?**
  _Cohesion score 0.08536585365853659 - nodes in this community are weakly interconnected._
- **Should `Login.vue` be split into smaller, more focused modules?**
  _Cohesion score 0.055944055944055944 - nodes in this community are weakly interconnected._