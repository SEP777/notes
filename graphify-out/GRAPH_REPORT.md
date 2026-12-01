# Graph Report - notes (2026-12-01)

## Corpus Check

- 407 files · ~95,252 words
- Verdict: corpus is large enough that graph structure adds value.
- Unclassified: 31 file(s) not represented in the graph (top: (none) 17, .service 4, .conf 2)

## Summary

- 2480 nodes · 5115 edges · 151 communities (92 shown, 59 thin omitted)
- Extraction: 97% EXTRACTED · 3% INFERRED · 0% AMBIGUOUS · INFERRED: 138 edges (avg confidence: 0.85)
- Token cost: 0 input · 0 output

## Graph Freshness

- Built from commit: `1f37a59e`
- Run `git rev-parse HEAD` and compare to check if the graph is stale.
- Run `graphify update .` after code changes (no API cost).

## Community Hubs (Navigation)

- Alert & Breadcrumb UI
- Voice Command Parser
- Board Controller Actions
- Avatar & Dropdown UI
- User Account Actions
- Auth Form Inputs
- Two-Factor Setup
- Folder Management Actions
- Navigation Menu UI
- Galaxy 3D View
- Note Editor & Titles
- NotesKnowledge
- Editor Toolbar Formatting
- Voice Command Panel
- Appearance & Theme Settings
- Dialog Components
- Pinboard View
- Note Controller & Board List
- Form Dialogs
- Select Components
- Inertia\Inertia
- Checkbox & Menu Items
- GalaxyController.php
- Note HTML Sanitizer
- vite.config.ts
- Sheet Components
- Board Link Routing
- Notes Index Page
- TwoFactorRecoveryCodes.vue
- Illuminate\Http\RedirectResponse
- Frontend Dependencies
- Settings Layout & Connector
- Note Model
- User
- Service Providers
- CI Test Workflow
- Auth Feature Tests
- NPM Package Config
- OTP Input Components
- Folder Tree & Transfer
- Galaxy 3D Scene
- TypeScript Config
- Import/Export Controllers
- Breadcrumbs & Header
- BoardLink
- Model Factories
- Sidebar State Provider
- Illuminate\Http\Request
- Sidebar Navigation
- VoiceWriteTest.php
- ImportNotes.php
- devDependencies
- Update Script & Console
- Password Reset Tests
- Paragraph Reordering
- Tiptap Note Editor
- Passkeys & Security Settings
- Drag-and-Drop Moving
- User Menu & Profile
- System Admin Tasks
- galaxyLayout.ts
- galaxyScene.ts
- shadcn Components Config
- Sidebar Folder Tree
- Database Migrations
- Global Type Declarations
- Voice Action Execution
- Authentication Tests
- Admin System Page
- @inertiajs/vue3
- Folder Colors & Dialog
- Tooltip Components
- NoteList.vue
- clsx
- Composer Scripts
- Autosave and HTTP Helpers
- App Sidebar Navigation
- Note List Date Formatting
- User Avatar Initials
- FolderIcon.vue
- Composer Package Metadata
- PHP Dev Dependencies
- Dependabot Configuration
- Security Settings Tests
- Two-Factor and Verification Tests
- Claude Connector Tests
- Registration Tests
- PHP Runtime Dependencies
- User Factory
- Passport OAuth Migrations
- App Shell Layout
- Collapsible UI Components
- Sheet UI Components
- Current URL Composable
- Skeleton Loading Components
- Board Pan and Zoom
- Composer Plugin Config
- NPM Build Scripts
- AlertError.vue
- Jobs Table Migration
- Boards Tables Migration
- Claude Permissions Migration
- Server Install Script
- PSR-4 Autoload Config
- Laravel Composer Extras
- Cache Table Migration
- Passkeys Table Migration
- Two-Factor Columns Migration
- Admin Flag Migration
- Folders and Notes Migration
- Custom Note Title Migration
- OAuth Auth Codes Migration
- OAuth Access Tokens Migration
- OAuth Clients Migration
- OAuth Device Codes Migration
- User Theme Migration
- Database Seeder
- Grid Pathfinding Heap
- pnpm Workspace Config
- Board Thread Routing
- Notes Import/Export Format

## God Nodes (most connected - your core abstractions)

1. `vue` - 139 edges
2. `User` - 115 edges
3. `cn()` - 94 edges
4. `reka-ui` - 78 edges
5. `Folder` - 66 edges
6. `Note` - 62 edges
7. `@inertiajs/vue3` - 57 edges
8. `@lucide/vue` - 53 edges
9. `@vueuse/core` - 46 edges
10. `NotesKnowledge` - 41 edges

## Surprising Connections (you probably didn't know these)

- `writer()` --references--> `User` [EXTRACTED]
  tests/Feature/Mcp/WriteToolsTest.php → app/Models/User.php
- `perform()` --references--> `User` [EXTRACTED]
  tests/Feature/Remote/VoiceWriteTest.php → app/Models/User.php
- `say()` --references--> `User` [EXTRACTED]
  tests/Feature/Remote/VoiceWriteTest.php → app/Models/User.php
- `connectedClient()` --references--> `User` [EXTRACTED]
  tests/Feature/Settings/ConnectorTest.php → app/Models/User.php
- `exportOf()` --references--> `User` [EXTRACTED]
  tests/Feature/Transfer/TransferTest.php → app/Models/User.php

## Import Cycles

- 2-file cycle: `resources/js/components/ui/badge/Badge.vue -> resources/js/components/ui/badge/index.ts -> resources/js/components/ui/badge/Badge.vue`
- 2-file cycle: `resources/js/components/ui/button/Button.vue -> resources/js/components/ui/button/index.ts -> resources/js/components/ui/button/Button.vue`
- 2-file cycle: `resources/js/components/ui/alert/Alert.vue -> resources/js/components/ui/alert/index.ts -> resources/js/components/ui/alert/Alert.vue`
- 3-file cycle: `resources/js/components/ui/sidebar/SidebarMenuButton.vue -> resources/js/components/ui/sidebar/SidebarMenuButtonChild.vue -> resources/js/components/ui/sidebar/index.ts -> resources/js/components/ui/sidebar/SidebarMenuButton.vue`

## Communities (151 total, 59 thin omitted)

### Community 0 - "Alert & Breadcrumb UI"

Cohesion: 0.04
Nodes (50): vue, props, props, props, props, props, props, props (+42 more)

### Community 1 - "Voice Command Parser"

Cohesion: 0.07
Nodes (16): {closure#1}(), {closure#2}(), {closure#5}(), {closure#6}(), {closure#7}(), ParseVoiceCommand, {closure#10}(), {closure#11}() (+8 more)

### Community 2 - "Board Controller Actions"

Cohesion: 0.14
Nodes (8): {closure#4}(), {closure#1}(), BoardController, {closure#1}(), BoardRequest, {closure#1}(), Board, BoardPolicy

### Community 3 - "Avatar & Dropdown UI"

Cohesion: 0.05
Nodes (36): reka-ui, props, delegatedProps, props, props, emits, forwarded, props (+28 more)

### Community 4 - "User Account Actions"

Cohesion: 0.12
Nodes (5): PasswordValidationRules, WrapFolderRequest, PasswordUpdateRequest, ProfileDeleteRequest, TwoFactorAuthenticationRequest

### Community 5 - "Auth Form Inputs"

Cohesion: 0.08
Nodes (13): emit, name, { register, isLoading, error, isSupported }, showForm, Props, props, { verify, isLoading, error, isSupported }, inputRef (+5 more)

### Community 6 - "Two-Factor Setup"

Cohesion: 0.09
Nodes (13): code, { copy, copied }, isOpen, modalConfig, pinInputContainerRef, Props, props, { qrCodeSvg, manualSetupKey, clearSetupData, fetchSetupData, errors } (+5 more)

### Community 7 - "Folder Management Actions"

Cohesion: 0.08
Nodes (13): {closure#1}(), DeleteFolder, SaveFolder, {closure#1}(), WrapInNewFolder, {closure#4}(), {closure#8}(), {closure#2}() (+5 more)

### Community 8 - "Navigation Menu UI"

Cohesion: 0.05
Nodes (35): class-variance-authority, @vueuse/core, delegatedProps, props, badgeVariants, BadgeVariants, delegatedProps, props (+27 more)

### Community 9 - "Galaxy 3D View"

Cohesion: 0.09
Nodes (23): autoRotate, choose(), container, failed, folderById, jump(), labelEls, labelFolders (+15 more)

### Community 10 - "Note Editor & Titles"

Cohesion: 0.07
Nodes (30): editorText(), cleanTitle(), firstLine(), boardHref, body, confirmDelete, deleting, editor (+22 more)

### Community 11 - "NotesKnowledge"

Cohesion: 0.06
Nodes (30): NotesKnowledge, NotesServer, CreateFolder, CreateNote, DeleteFolder, DeleteNote, GetBoard, GetNote (+22 more)

### Community 12 - "Editor Toolbar Formatting"

Cohesion: 0.07
Nodes (27): copySelection(), cursorPlaced, dictating, emit, formatButtons, formatOpen, insertDictated(), justCopied (+19 more)

### Community 13 - "Voice Command Panel"

Cohesion: 0.06
Nodes (56): busy, cancel(), canListen, Choice, choices, choose(), close(), collapse() (+48 more)

### Community 14 - "Appearance & Theme Settings"

Cohesion: 0.11
Nodes (25): { appearance, updateAppearance }, tabs, appearance, getStoredAppearance(), handleSystemThemeChange(), initializeTheme(), LIGHT_ONLY_THEMES, mediaQuery() (+17 more)

### Community 15 - "Dialog Components"

Cohesion: 0.06
Nodes (23): emits, forwarded, props, props, delegatedProps, emits, forwarded, props (+15 more)

### Community 16 - "Pinboard View"

Cohesion: 0.07
Nodes (30): backHref, BoardLink, byId, Card, cards, confirmDelete, connect(), deleting (+22 more)

### Community 17 - "Note Controller & Board List"

Cohesion: 0.10
Nodes (6): BoardList, {closure#5}(), {closure#6}(), NoteController, RemoteController, NoteRequest

### Community 18 - "Form Dialogs"

Cohesion: 0.10
Nodes (18): formAction, open, props, emit, open, passwordInput, choose(), emit (+10 more)

### Community 19 - "Select Components"

Cohesion: 0.06
Nodes (19): emits, forwarded, props, delegatedProps, emits, forwarded, props, props (+11 more)

### Community 21 - "Checkbox & Menu Items"

Cohesion: 0.07
Nodes (20): @lucide/vue, delegatedProps, emits, forwarded, props, delegatedProps, emits, forwarded (+12 more)

### Community 22 - "GalaxyController.php"

Cohesion: 0.13
Nodes (7): CreateNewUser, ProfileValidationRules, {closure#1}(), {closure#3}(), GalaxyController, {closure#5}(), GET /()

### Community 23 - "Note HTML Sanitizer"

Cohesion: 0.13
Nodes (11): {closure#1}(), NoteHtml, {closure#2}(), {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}() (+3 more)

### Community 25 - "vite.config.ts"

Cohesion: 0.15
Nodes (12): @inertiajs/vite@^3.0.0, laravel-vite-plugin@^3.0.0, @laravel/vite-plugin-wayfinder@^0.1.3, @tailwindcss/vite@^4.1.11, vite-plus@1.4.0, @vitejs/plugin-vue@^6.0.0, @inertiajs/vite, laravel-vite-plugin (+4 more)

### Community 26 - "Sheet Components"

Cohesion: 0.09
Nodes (15): emits, forwarded, props, props, delegatedProps, props, props, props (+7 more)

### Community 27 - "Board Link Routing"

Cohesion: 0.13
Nodes (25): anchor(), Bezier, bezierAt(), catmullRom(), center(), densify(), hits(), inflate() (+17 more)

### Community 28 - "Notes Index Page"

Cohesion: 0.08
Nodes (18): backDropKey, backHref, backLabel, boardDialog, confirmDelete, creating, deleting, folderDialog (+10 more)

### Community 30 - "TwoFactorRecoveryCodes.vue"

Cohesion: 0.09
Nodes (13): { hasSetupData, clearTwoFactorAuthData }, Props, showSetupModal, isRecoveryCodesVisible, recoveryCodeSectionRef, { recoveryCodesList, fetchRecoveryCodes, errors }, errors, hasSetupData (+5 more)

### Community 32 - "Illuminate\Http\RedirectResponse"

Cohesion: 0.08
Nodes (12): {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), Controller, {closure#1}(), ConnectorController, ProfileController (+4 more)

### Community 33 - "Frontend Dependencies"

Cohesion: 0.07
Nodes (29): dependencies, class-variance-authority@^0.7.1, @fontsource/instrument-sans@^5.3.0, @fontsource-variable/bricolage-grotesque@^5.3.0, @inertiajs/vue3@^3.0.0, @laravel/passkeys@^0.2.0, @lucide/vue@^1.17.0, reka-ui@^2.9.8 (+21 more)

### Community 34 - "Settings Layout & Connector"

Cohesion: 0.10
Nodes (12): Props, props, buttonVariants, ButtonVariants, { isCurrentOrParentUrl }, sidebarNavItems, App, busy (+4 more)

### Community 35 - "Note Model"

Cohesion: 0.09
Nodes (10): {closure#2}(), {closure#1}(), {closure#4}(), {closure#4}(), {closure#1}(), {closure#2}(), Note, NotePolicy (+2 more)

### Community 36 - "User"

Cohesion: 0.09
Nodes (3): RemoteControl, User, FolderPolicy

### Community 38 - "CI Test Workflow"

Cohesion: 0.10
Nodes (20): runs-on, steps, jobs, ci, name, on, pull_request, push (+12 more)

### Community 39 - "Auth Feature Tests"

Cohesion: 0.12
Nodes (5): {closure#1}(), PasswordConfirmationTest, ExampleTest, ProfileUpdateTest, TestCase

### Community 40 - "NPM Package Config"

Cohesion: 0.13
Nodes (20): optionalDependencies, @laravel/multiplex@^0.4.1, lightningcss-linux-x64-gnu@^1.29.1, lightningcss-win32-x64-msvc@^1.29.1, @rollup/rollup-linux-x64-gnu@4.9.5, @rollup/rollup-win32-x64-msvc@4.9.5, @tailwindcss/oxide-linux-x64-gnu@^4.0.1, @tailwindcss/oxide-win32-x64-msvc@^4.0.1 (+12 more)

### Community 41 - "OTP Input Components"

Cohesion: 0.11
Nodes (14): delegatedProps, emits, forwarded, props, delegatedProps, forwarded, props, forwarded (+6 more)

### Community 42 - "Folder Tree & Transfer"

Cohesion: 0.15
Nodes (10): tree, options, buildFolderTree(), flattenFolderTree(), exportUrl, fileInput, folderOptions, form (+2 more)

### Community 44 - "TypeScript Config"

Cohesion: 0.10
Nodes (20): compilerOptions, allowJs, esModuleInterop, forceConsistentCasingInFileNames, isolatedModules, jsx, jsxImportSource, lib (+12 more)

### Community 45 - "Import/Export Controllers"

Cohesion: 0.22
Nodes (3): ExportNotes, ImportNotes, TransferController

### Community 46 - "Breadcrumbs & Header"

Cohesion: 0.14
Nodes (5): Props, Props, { breadcrumbs = [] }, BreadcrumbItem, NavItem

### Community 48 - "BoardLink"

Cohesion: 0.07
Nodes (14): {closure#1}(), {closure#2}(), {closure#3}(), {closure#5}(), {closure#6}(), {closure#7}(), {closure#8}(), {closure#1}() (+6 more)

### Community 50 - "Sidebar State Provider"

Cohesion: 0.15
Nodes (16): stop, emits, isMobile, open, openMobile, props, setOpen(), setOpenMobile() (+8 more)

### Community 52 - "Illuminate\Http\Request"

Cohesion: 0.08
Nodes (15): EnsureAdmin, HandleAppearance, {closure#2}(), HandleInertiaRequests, IntendedRedirect, {closure#1}(), {closure#10}(), {closure#2}() (+7 more)

### Community 53 - "Sidebar Navigation"

Cohesion: 0.14
Nodes (5): Props, { isCurrentUrl }, { isMobile, state }, page, user

### Community 54 - "VoiceWriteTest.php"

Cohesion: 0.32
Nodes (15): {closure#1}(), {closure#10}(), {closure#11}(), {closure#12}(), {closure#13}(), {closure#2}(), {closure#3}(), {closure#4}() (+7 more)

### Community 56 - "devDependencies"

Cohesion: 0.15
Nodes (13): devDependencies, concurrently@^10.0.3, @types/node@^22.13.5, @types/three@0.187.0, typescript@^5.2.2, vite@npm:@voidzero-dev/vite-plus-core@1.4.0, vue-tsc@^3.3.13, concurrently (+5 more)

### Community 57 - "Update Script & Console"

Cohesion: 0.16
Nodes (4): {closure#1}(), {closure#2}(), EmailVerificationTest, {closure#1}()

### Community 59 - "Paragraph Reordering"

Cohesion: 0.15
Nodes (15): @tiptap/core@3.33.1, @tiptap/core, autoScroll(), changed, draggingKey, emit, { groups, gaps }, Item (+7 more)

### Community 60 - "Tiptap Note Editor"

Cohesion: 0.25
Nodes (10): isBlankNode(), joinParagraphs(), noteExtensions(), paragraphAround(), ParagraphGroups, paragraphGroups(), ParagraphMarks, Range (+2 more)

### Community 61 - "Passkeys & Security Settings"

Cohesion: 0.13
Nodes (7): Props, Props, props, Auth, Passkey, TwoFactorConfigContent, User

### Community 62 - "Drag-and-Drop Moving"

Cohesion: 0.21
Nodes (14): onKey(), attach(), cancelPress(), autoScroll(), begin(), DragElement, DragSource, findTarget() (+6 more)

### Community 63 - "User Menu & Profile"

Cohesion: 0.14
Nodes (3): Props, page, user

### Community 64 - "System Admin Tasks"

Cohesion: 0.13
Nodes (4): SystemController, {closure#1}(), {closure#2}(), ServerTasks

### Community 65 - "galaxyLayout.ts"

Cohesion: 0.20
Nodes (9): FolderNode, GalaxyFolder, GalaxyNote, NoteNode, RING_GAP, savedGalaxyView, onAppCommand(), props (+1 more)

### Community 66 - "galaxyScene.ts"

Cohesion: 0.25
Nodes (5): buildLayout(), GalaxyLayout, seeded(), Pick, StarLayer

### Community 67 - "shadcn Components Config"

Cohesion: 0.12
Nodes (15): aliases, components, composables, lib, ui, utils, iconLibrary, $schema (+7 more)

### Community 68 - "Sidebar Folder Tree"

Cohesion: 0.16
Nodes (8): blockers(), expanded, page, props, descendantIds(), folderDropBlockers(), FolderNode, subfolderBlockers()

### Community 69 - "Database Migrations"

Cohesion: 0.20
Nodes (7): {closure#1}(), {closure#2}(), {closure#3}(), {closure#1}(), {closure#3}(), {closure#5}(), {closure#6}()

### Community 70 - "Global Type Declarations"

Cohesion: 0.14
Nodes (13): @inertiajs/core, InertiaConfig, vite/client, ImportMeta, ImportMetaEnv, vue, ComponentCustomProperties, GlobalDirectives (+5 more)

### Community 73 - "Admin System Page"

Cohesion: 0.14
Nodes (6): busy, data, Payload, props, stateLabel, UpdateStatus

### Community 74 - "@inertiajs/vue3"

Cohesion: 0.09
Nodes (14): @inertiajs/vue3, Props, Props, page, { title = '', description = '' }, initializeFlashToast(), Chapter, props (+6 more)

### Community 75 - "Folder Colors & Dialog"

Cohesion: 0.25
Nodes (9): color, customColor, formAction, open, props, title, DEFAULT_FOLDER_COLOR, FOLDER_COLORS (+1 more)

### Community 76 - "Tooltip Components"

Cohesion: 0.10
Nodes (12): delegatedProps, { isMobile, state }, props, emits, forwarded, props, delegatedProps, emits (+4 more)

### Community 78 - "clsx"

Cohesion: 0.33
Nodes (4): clsx@^2.1.1, @tiptap/pm@3.33.1, clsx, @tiptap/pm

### Community 79 - "Composer Scripts"

Cohesion: 0.15
Nodes (13): scripts, ci:check, dev, lint, lint:check, post-autoload-dump, post-create-project-cmd, post-root-package-install (+5 more)

### Community 80 - "Autosave and HTTP Helpers"

Cohesion: 0.22
Nodes (12): vue-sonner@^2.0.0, vue-sonner, sendJson(), xsrfToken(), dirty(), moveTo(), onBeforeUnload(), onHidden() (+4 more)

### Community 81 - "App Sidebar Navigation"

Cohesion: 0.15
Nodes (7): activeId, activePath, isAdmin, { isCurrentUrl, isCurrentOrParentUrl }, page, { setOpenMobile }, showFolderDialog

### Community 82 - "Note List Date Formatting"

Cohesion: 0.29
Nodes (7): formatListDate(), formatLongDate(), long, short, startOfDay(), time, weekday

### Community 83 - "User Avatar Initials"

Cohesion: 0.19
Nodes (8): { getInitials }, Props, props, showAvatar, getInitial(), getInitials(), useInitials(), UseInitialsReturn

### Community 85 - "Composer Package Metadata"

Cohesion: 0.17
Nodes (11): autoload-dev, psr-4, description, keywords, license, minimum-stability, name, prefer-stable (+3 more)

### Community 86 - "PHP Dev Dependencies"

Cohesion: 0.17
Nodes (12): require-dev, fakerphp/faker, larastan/larastan, laravel/pail, laravel/pao, laravel/pint, laravel/sail, mockery/mockery (+4 more)

### Community 87 - "Dependabot Configuration"

Cohesion: 0.17
Nodes (11): default-days, patterns, github-actions, interval, updates, cooldown, directory, groups (+3 more)

### Community 88 - "Security Settings Tests"

Cohesion: 0.19
Nodes (4): {closure#1}(), {closure#1}(), {closure#2}(), SecurityTest

### Community 92 - "Claude Connector Tests"

Cohesion: 0.23
Nodes (4): {closure#1}(), {closure#3}(), {closure#5}(), connectedClient()

### Community 94 - "PHP Runtime Dependencies"

Cohesion: 0.20
Nodes (10): require, inertiajs/inertia-laravel, laravel/chisel, laravel/fortify, laravel/framework, laravel/mcp, laravel/passport, laravel/tinker (+2 more)

### Community 99 - "App Shell Layout"

Cohesion: 0.22
Nodes (5): className, Props, props, Props, AppVariant

### Community 100 - "Collapsible UI Components"

Cohesion: 0.22
Nodes (5): emits, forwarded, props, props, props

### Community 101 - "Sheet UI Components"

Cohesion: 0.22
Nodes (7): delegatedProps, emits, forwarded, props, SheetContentProps, delegatedProps, props

### Community 102 - "Current URL Composable"

Cohesion: 0.33
Nodes (8): currentUrlReactive, page, useCurrentUrl(), isCurrentOrParentUrl(), isCurrentUrl(), whenCurrentUrl(), UseCurrentUrlReturn, toUrl()

### Community 103 - "Skeleton Loading Components"

Cohesion: 0.25
Nodes (4): props, width, props, SkeletonProps

### Community 104 - "Board Pan and Zoom"

Cohesion: 0.25
Nodes (8): bringToFront(), clampScale(), fit(), onPointerMove(), onWheel(), toWorld(), zoomAt(), zoomButton()

### Community 106 - "Composer Plugin Config"

Cohesion: 0.29
Nodes (7): pestphp/pest-plugin, php-http/discovery, config, allow-plugins, optimize-autoloader, preferred-install, sort-packages

### Community 107 - "NPM Build Scripts"

Cohesion: 0.29
Nodes (7): scripts, build, build:ssr, check, check:fix, dev, types:check

### Community 108 - "AlertError.vue"

Cohesion: 0.16
Nodes (7): Props, props, uniqueErrors, props, props, alertVariants, AlertVariants

### Community 109 - "Jobs Table Migration"

Cohesion: 0.33
Nodes (3): {closure#1}(), {closure#2}(), {closure#3}()

### Community 110 - "Boards Tables Migration"

Cohesion: 0.33
Nodes (3): {closure#1}(), {closure#2}(), {closure#3}()

### Community 111 - "Claude Permissions Migration"

Cohesion: 0.33
Nodes (3): {closure#1}(), {closure#2}(), {closure#3}()

### Community 112 - "Server Install Script"

Cohesion: 0.60
Nodes (5): as_app(), die(), say(), install-server.sh script, warn()

### Community 113 - "PSR-4 Autoload Config"

Cohesion: 0.40
Nodes (5): autoload, psr-4, App\\, Database\\Factories\\, Database\\Seeders\\

### Community 114 - "Laravel Composer Extras"

Cohesion: 0.40
Nodes (5): extra, laravel, post-create-project, dont-discover, installer

### Community 133 - "Board Thread Routing"

Cohesion: 0.67
Nodes (3): computeRoutes(), rectOf(), scheduleRoutes()

## Knowledge Gaps

- **59 thin communities (<3 nodes) omitted from report** — run `graphify query` to explore isolated nodes.

## Suggested Questions

_Questions this graph is uniquely positioned to answer:_

- **Why does `vue` connect `Alert & Breadcrumb UI` to `Avatar & Dropdown UI`, `Auth Form Inputs`, `Two-Factor Setup`, `Navigation Menu UI`, `Galaxy 3D View`, `Note Editor & Titles`, `Editor Toolbar Formatting`, `Voice Command Panel`, `Appearance & Theme Settings`, `Dialog Components`, `Pinboard View`, `Form Dialogs`, `Select Components`, `Checkbox & Menu Items`, `Sheet Components`, `Notes Index Page`, `TwoFactorRecoveryCodes.vue`, `Frontend Dependencies`, `Settings Layout & Connector`, `NPM Package Config`, `OTP Input Components`, `Folder Tree & Transfer`, `Breadcrumbs & Header`, `Sidebar State Provider`, `Sidebar Navigation`, `Paragraph Reordering`, `Drag-and-Drop Moving`, `User Menu & Profile`, `galaxyLayout.ts`, `Sidebar Folder Tree`, `Global Type Declarations`, `Admin System Page`, `@inertiajs/vue3`, `Folder Colors & Dialog`, `Tooltip Components`, `App Sidebar Navigation`, `User Avatar Initials`, `FolderIcon.vue`, `App Shell Layout`, `Sheet UI Components`, `Current URL Composable`, `Skeleton Loading Components`, `AlertError.vue`?**
  _High betweenness centrality (0.131) - this node is a cross-community bridge._
- **Should `Alert & Breadcrumb UI` be split into smaller, more focused modules?**
  _Cohesion score 0.044673539518900345 - nodes in this community are weakly interconnected._
- **Why does `User` connect `User` to `Voice Command Parser`, `Board Controller Actions`, `Email Verification Tests`, `User Account Actions`, `Theme Tests`, `Folder Management Actions`, `NotesKnowledge`, `Inertia\Inertia`, `GalaxyController.php`, `Server Tasks System`, `Board Tests`, `Note Tests`, `Note Model`, `Auth Feature Tests`, `Import/Export Controllers`, `BoardLink`, `Model Factories`, `Folder Tests`, `VoiceWriteTest.php`, `ImportNotes.php`, `Update Script & Console`, `Password Reset Tests`, `Voice Action Execution`, `Authentication Tests`, `Security Settings Tests`, `Claude Connector Tests`, `Registration Tests`, `Handbook Loader and Config`, `User Factory`, `Database Seeder`?**
  _High betweenness centrality (0.069) - this node is a cross-community bridge._
- **Should `Voice Command Parser` be split into smaller, more focused modules?**
  _Cohesion score 0.07242063492063493 - nodes in this community are weakly interconnected._
- **Why does `@lucide/vue` connect `Checkbox & Menu Items` to `Alert & Breadcrumb UI`, `Avatar & Dropdown UI`, `Auth Form Inputs`, `Two-Factor Setup`, `Navigation Menu UI`, `Galaxy 3D View`, `Note Editor & Titles`, `Editor Toolbar Formatting`, `Voice Command Panel`, `Appearance & Theme Settings`, `Dialog Components`, `Pinboard View`, `Form Dialogs`, `Select Components`, `Notes Index Page`, `TwoFactorRecoveryCodes.vue`, `Frontend Dependencies`, `Settings Layout & Connector`, `NPM Package Config`, `OTP Input Components`, `Folder Tree & Transfer`, `Breadcrumbs & Header`, `Sidebar Navigation`, `Paragraph Reordering`, `Passkeys & Security Settings`, `User Menu & Profile`, `Sidebar Folder Tree`, `Admin System Page`, `@inertiajs/vue3`, `Folder Colors & Dialog`, `NoteList.vue`, `App Sidebar Navigation`, `FolderIcon.vue`, `Sheet UI Components`, `AlertError.vue`?**
  _High betweenness centrality (0.023) - this node is a cross-community bridge._
- **Should `Board Controller Actions` be split into smaller, more focused modules?**
  _Cohesion score 0.14285714285714285 - nodes in this community are weakly interconnected._
- **Should `Avatar & Dropdown UI` be split into smaller, more focused modules?**
  _Cohesion score 0.048265460030165915 - nodes in this community are weakly interconnected._
