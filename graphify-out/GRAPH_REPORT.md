# Graph Report - notes  (2026-12-01)

## Corpus Check
- cluster-only mode — file stats not available

## Summary
- 2479 nodes · 5112 edges · 155 communities (98 shown, 57 thin omitted)
- Extraction: 97% EXTRACTED · 3% INFERRED · 0% AMBIGUOUS · INFERRED: 138 edges (avg confidence: 0.85)
- Token cost: 178,345 input · 2,046 output

## Graph Freshness
- Built from commit: `6d1e2a81`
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
- MCP Note Tools
- Editor Toolbar Formatting
- Voice Command Panel
- Appearance & Theme Settings
- Dialog Components
- Pinboard View
- Note Controller & Board List
- Form Dialogs
- Select Components
- Handbook & Page Controllers
- Checkbox & Menu Items
- Remote & Galaxy Controllers
- Note HTML Sanitizer
- Frontend Dev Dependencies
- Sheet Components
- Board Link Routing
- Notes Index Page
- App Shell & Recovery Codes
- MCP Knowledge Access
- Frontend Dependencies
- Settings Layout & Connector
- Note Model
- User Model & Note Policy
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
- Route Definitions
- Model Factories
- Sidebar State Provider
- HTTP Middleware
- Sidebar Navigation
- Voice Command Chain
- Transactional Write Actions
- MCP Notes Server
- Update Script & Console
- Password Reset Tests
- Paragraph Reordering
- Tiptap Note Editor
- Passkeys & Security Settings
- Drag-and-Drop Moving
- User Menu & Profile
- System Admin Tasks
- App Bootstrap & Inertia
- MCP Server Tests
- shadcn Components Config
- Sidebar Folder Tree
- Database Migrations
- Global Type Declarations
- Voice Action Execution
- Authentication Tests
- Admin System Page
- Help Handbook Pages
- Folder Colors & Dialog
- Tooltip Components
- Remote Command Polling
- Remote Control Backend
- Composer Scripts
- Autosave and HTTP Helpers
- App Sidebar Navigation
- Note List Date Formatting
- User Avatar Initials
- Notes Export
- Composer Package Metadata
- PHP Dev Dependencies
- Dependabot Configuration
- Security Settings Tests
- Alert and Badge Components
- Two-Factor and Verification Tests
- MCP Write Tools Tests
- Claude Connector Tests
- Registration Tests
- PHP Runtime Dependencies
- Passkey Registration
- User Factory
- Passport OAuth Migrations
- App Shell Layout
- Collapsible UI Components
- Sheet UI Components
- Current URL Composable
- Skeleton Loading Components
- Board Pan and Zoom
- MCP Write Tool Base
- Composer Plugin Config
- NPM Build Scripts
- Alert Error Display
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
- `writer()` --references--> `User`  [EXTRACTED]
  tests/Feature/Mcp/WriteToolsTest.php → app/Models/User.php
- `perform()` --references--> `User`  [EXTRACTED]
  tests/Feature/Remote/VoiceWriteTest.php → app/Models/User.php
- `say()` --references--> `User`  [EXTRACTED]
  tests/Feature/Remote/VoiceWriteTest.php → app/Models/User.php
- `connectedClient()` --references--> `User`  [EXTRACTED]
  tests/Feature/Settings/ConnectorTest.php → app/Models/User.php
- `exportOf()` --references--> `User`  [EXTRACTED]
  tests/Feature/Transfer/TransferTest.php → app/Models/User.php

## Import Cycles
- 2-file cycle: `resources/js/components/ui/badge/Badge.vue -> resources/js/components/ui/badge/index.ts -> resources/js/components/ui/badge/Badge.vue`
- 2-file cycle: `resources/js/components/ui/button/Button.vue -> resources/js/components/ui/button/index.ts -> resources/js/components/ui/button/Button.vue`
- 2-file cycle: `resources/js/components/ui/alert/Alert.vue -> resources/js/components/ui/alert/index.ts -> resources/js/components/ui/alert/Alert.vue`
- 3-file cycle: `resources/js/components/ui/sidebar/SidebarMenuButton.vue -> resources/js/components/ui/sidebar/SidebarMenuButtonChild.vue -> resources/js/components/ui/sidebar/index.ts -> resources/js/components/ui/sidebar/SidebarMenuButton.vue`

## Communities (155 total, 57 thin omitted)

### Community 0 - "Alert & Breadcrumb UI"
Cohesion: 0.04
Nodes (53): vue, props, props, props, props, props, props, props (+45 more)

### Community 1 - "Voice Command Parser"
Cohesion: 0.07
Nodes (16): {closure#1}(), {closure#2}(), {closure#5}(), {closure#6}(), {closure#7}(), ParseVoiceCommand, {closure#10}(), {closure#11}() (+8 more)

### Community 2 - "Board Controller Actions"
Cohesion: 0.08
Nodes (23): {closure#4}(), {closure#1}(), BoardController, {closure#1}(), BoardRequest, {closure#1}(), Board, BoardPolicy (+15 more)

### Community 3 - "Avatar & Dropdown UI"
Cohesion: 0.05
Nodes (36): reka-ui, props, delegatedProps, props, props, emits, forwarded, props (+28 more)

### Community 4 - "User Account Actions"
Cohesion: 0.07
Nodes (10): CreateNewUser, ResetUserPassword, PasswordValidationRules, ProfileValidationRules, SecurityController, WrapFolderRequest, PasswordUpdateRequest, ProfileDeleteRequest (+2 more)

### Community 5 - "Auth Form Inputs"
Cohesion: 0.09
Nodes (9): Props, props, { verify, isLoading, error, isSupported }, inputRef, props, showPassword, Props, inputEmail (+1 more)

### Community 6 - "Two-Factor Setup"
Cohesion: 0.06
Nodes (22): { hasSetupData, clearTwoFactorAuthData }, showSetupModal, code, { copy, copied }, isOpen, modalConfig, pinInputContainerRef, Props (+14 more)

### Community 7 - "Folder Management Actions"
Cohesion: 0.10
Nodes (12): {closure#1}(), DeleteFolder, SaveFolder, {closure#1}(), WrapInNewFolder, {closure#2}(), {closure#3}(), FolderController (+4 more)

### Community 8 - "Navigation Menu UI"
Cohesion: 0.06
Nodes (30): @vueuse/core, delegatedProps, props, navigationMenuTriggerStyle, delegatedProps, emits, forwarded, props (+22 more)

### Community 9 - "Galaxy 3D View"
Cohesion: 0.07
Nodes (34): autoRotate, choose(), container, failed, folderById, jump(), labelEls, labelFolders (+26 more)

### Community 10 - "Note Editor & Titles"
Cohesion: 0.07
Nodes (30): editorText(), cleanTitle(), firstLine(), boardHref, body, confirmDelete, deleting, editor (+22 more)

### Community 11 - "MCP Note Tools"
Cohesion: 0.14
Nodes (8): CreateFolder, DeleteNote, GetNote, ListBoards, ListNotes, ShowInApp, UpdateFolder, UpdateNote

### Community 12 - "Editor Toolbar Formatting"
Cohesion: 0.07
Nodes (27): copySelection(), cursorPlaced, dictating, emit, formatButtons, formatOpen, insertDictated(), justCopied (+19 more)

### Community 13 - "Voice Command Panel"
Cohesion: 0.08
Nodes (30): busy, canListen, Choice, choices, close(), expanded, flash, focusInput() (+22 more)

### Community 14 - "Appearance & Theme Settings"
Cohesion: 0.10
Nodes (26): { appearance, updateAppearance }, tabs, appearance, getStoredAppearance(), handleSystemThemeChange(), initializeTheme(), LIGHT_ONLY_THEMES, mediaQuery() (+18 more)

### Community 15 - "Dialog Components"
Cohesion: 0.06
Nodes (23): emits, forwarded, props, props, delegatedProps, emits, forwarded, props (+15 more)

### Community 16 - "Pinboard View"
Cohesion: 0.07
Nodes (30): backHref, BoardLink, byId, Card, cards, confirmDelete, connect(), deleting (+22 more)

### Community 17 - "Note Controller & Board List"
Cohesion: 0.08
Nodes (7): BoardList, {closure#5}(), {closure#6}(), NoteController, {closure#1}(), ConnectorController, NoteRequest

### Community 18 - "Form Dialogs"
Cohesion: 0.11
Nodes (14): formAction, open, props, emit, open, passwordInput, description, form (+6 more)

### Community 19 - "Select Components"
Cohesion: 0.06
Nodes (19): emits, forwarded, props, delegatedProps, emits, forwarded, props, props (+11 more)

### Community 20 - "Handbook & Page Controllers"
Cohesion: 0.11
Nodes (11): LoadHandbook, {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), {closure#1}(), {closure#3}(), HelpController (+3 more)

### Community 21 - "Checkbox & Menu Items"
Cohesion: 0.07
Nodes (21): @lucide/vue, delegatedProps, emits, forwarded, props, delegatedProps, emits, forwarded (+13 more)

### Community 22 - "Remote & Galaxy Controllers"
Cohesion: 0.13
Nodes (11): GalaxyController, RemoteController, {closure#1}(), {closure#10}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}() (+3 more)

### Community 23 - "Note HTML Sanitizer"
Cohesion: 0.13
Nodes (11): {closure#1}(), NoteHtml, {closure#2}(), {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}() (+3 more)

### Community 25 - "Frontend Dev Dependencies"
Cohesion: 0.09
Nodes (25): @inertiajs/vite@^3.0.0, laravel-vite-plugin@^3.0.0, devDependencies, concurrently@^10.0.3, @laravel/vite-plugin-wayfinder@^0.1.3, @tailwindcss/vite@^4.1.11, @types/node@^22.13.5, @types/three@0.187.0 (+17 more)

### Community 26 - "Sheet Components"
Cohesion: 0.09
Nodes (15): emits, forwarded, props, props, delegatedProps, props, props, props (+7 more)

### Community 27 - "Board Link Routing"
Cohesion: 0.13
Nodes (25): anchor(), Bezier, bezierAt(), catmullRom(), center(), densify(), hits(), inflate() (+17 more)

### Community 28 - "Notes Index Page"
Cohesion: 0.08
Nodes (18): backDropKey, backHref, backLabel, boardDialog, confirmDelete, creating, deleting, folderDialog (+10 more)

### Community 30 - "App Shell & Recovery Codes"
Cohesion: 0.12
Nodes (8): @inertiajs/vue3, Props, isRecoveryCodesVisible, recoveryCodeSectionRef, { recoveryCodesList, fetchRecoveryCodes, errors }, page, { title = '', description = '' }, initializeFlashToast()

### Community 33 - "Frontend Dependencies"
Cohesion: 0.09
Nodes (23): dependencies, class-variance-authority@^0.7.1, clsx@^2.1.1, @fontsource/instrument-sans@^5.3.0, @fontsource-variable/bricolage-grotesque@^5.3.0, @inertiajs/vue3@^3.0.0, @lucide/vue@^1.17.0, reka-ui@^2.9.8 (+15 more)

### Community 34 - "Settings Layout & Connector"
Cohesion: 0.11
Nodes (12): Props, props, buttonVariants, ButtonVariants, { isCurrentOrParentUrl }, sidebarNavItems, App, busy (+4 more)

### Community 35 - "Note Model"
Cohesion: 0.14
Nodes (9): {closure#2}(), {closure#1}(), {closure#4}(), {closure#4}(), {closure#1}(), {closure#2}(), Note, {closure#1}() (+1 more)

### Community 37 - "Service Providers"
Cohesion: 0.13
Nodes (4): AppServiceProvider, {closure#1}(), {closure#2}(), FortifyServiceProvider

### Community 38 - "CI Test Workflow"
Cohesion: 0.10
Nodes (20): runs-on, steps, jobs, ci, name, on, pull_request, push (+12 more)

### Community 39 - "Auth Feature Tests"
Cohesion: 0.14
Nodes (5): {closure#1}(), PasswordConfirmationTest, ExampleTest, ProfileUpdateTest, TestCase

### Community 40 - "NPM Package Config"
Cohesion: 0.13
Nodes (20): optionalDependencies, @laravel/multiplex@^0.4.1, lightningcss-linux-x64-gnu@^1.29.1, lightningcss-win32-x64-msvc@^1.29.1, @rollup/rollup-linux-x64-gnu@4.9.5, @rollup/rollup-win32-x64-msvc@4.9.5, @tailwindcss/oxide-linux-x64-gnu@^4.0.1, @tailwindcss/oxide-win32-x64-msvc@^4.0.1 (+12 more)

### Community 41 - "OTP Input Components"
Cohesion: 0.10
Nodes (16): vue-input-otp@^0.3.2, vue-input-otp, delegatedProps, emits, forwarded, props, delegatedProps, forwarded (+8 more)

### Community 42 - "Folder Tree & Transfer"
Cohesion: 0.12
Nodes (14): tree, choose(), emit, open, options, page, buildFolderTree(), flattenFolderTree() (+6 more)

### Community 43 - "Galaxy 3D Scene"
Cohesion: 0.14
Nodes (5): GalaxyLayout, Vec3, GalaxyScene, Pick, StarLayer

### Community 44 - "TypeScript Config"
Cohesion: 0.10
Nodes (20): compilerOptions, allowJs, esModuleInterop, forceConsistentCasingInFileNames, isolatedModules, jsx, jsxImportSource, lib (+12 more)

### Community 45 - "Import/Export Controllers"
Cohesion: 0.15
Nodes (6): ExportNotes, ImportNotes, Controller, ThemeController, TransferController, Themes

### Community 46 - "Breadcrumbs & Header"
Cohesion: 0.14
Nodes (5): Props, Props, { breadcrumbs = [] }, BreadcrumbItem, NavItem

### Community 49 - "Model Factories"
Cohesion: 0.12
Nodes (3): BoardFactory, FolderFactory, NoteFactory

### Community 50 - "Sidebar State Provider"
Cohesion: 0.15
Nodes (16): stop, emits, isMobile, open, openMobile, props, setOpen(), setOpenMobile() (+8 more)

### Community 52 - "HTTP Middleware"
Cohesion: 0.17
Nodes (3): EnsureAdmin, HandleAppearance, IntendedRedirect

### Community 53 - "Sidebar Navigation"
Cohesion: 0.14
Nodes (5): Props, { isCurrentUrl }, { isMobile, state }, page, user

### Community 54 - "Voice Command Chain"
Cohesion: 0.22
Nodes (18): cancel(), choose(), collapse(), confirmPending(), done(), failed(), performStep(), pickChoice() (+10 more)

### Community 55 - "Transactional Write Actions"
Cohesion: 0.12
Nodes (4): {closure#4}(), {closure#8}(), {closure#2}(), {closure#1}()

### Community 56 - "MCP Notes Server"
Cohesion: 0.12
Nodes (3): NotesServer, ListFolders, SearchNotes

### Community 57 - "Update Script & Console"
Cohesion: 0.18
Nodes (3): {closure#1}(), {closure#2}(), EmailVerificationTest

### Community 59 - "Paragraph Reordering"
Cohesion: 0.15
Nodes (15): @tiptap/core@3.33.1, @tiptap/core, autoScroll(), changed, draggingKey, emit, { groups, gaps }, Item (+7 more)

### Community 60 - "Tiptap Note Editor"
Cohesion: 0.15
Nodes (16): @tiptap/extensions@3.33.1, @tiptap/pm@3.33.1, @tiptap/starter-kit@3.33.1, @tiptap/extensions, @tiptap/pm, @tiptap/starter-kit, isBlankNode(), joinParagraphs() (+8 more)

### Community 61 - "Passkeys & Security Settings"
Cohesion: 0.13
Nodes (8): Props, Props, Props, props, Auth, Passkey, TwoFactorConfigContent, User

### Community 62 - "Drag-and-Drop Moving"
Cohesion: 0.21
Nodes (14): onKey(), attach(), cancelPress(), autoScroll(), begin(), DragElement, DragSource, findTarget() (+6 more)

### Community 63 - "User Menu & Profile"
Cohesion: 0.15
Nodes (3): Props, page, user

### Community 65 - "App Bootstrap & Inertia"
Cohesion: 0.15
Nodes (5): {closure#2}(), HandleInertiaRequests, {closure#1}(), {closure#2}(), {closure#3}()

### Community 66 - "MCP Server Tests"
Cohesion: 0.17
Nodes (8): GetBoard, audiNotes(), {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), {closure#6}()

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

### Community 74 - "Help Handbook Pages"
Cohesion: 0.21
Nodes (8): Props, Chapter, props, query, results, snippet(), terms, ChapterLink

### Community 75 - "Folder Colors & Dialog"
Cohesion: 0.19
Nodes (11): color, customColor, formAction, open, props, title, props, style (+3 more)

### Community 76 - "Tooltip Components"
Cohesion: 0.14
Nodes (9): emits, forwarded, props, delegatedProps, emits, forwarded, props, props (+1 more)

### Community 77 - "Remote Command Polling"
Cohesion: 0.14
Nodes (8): AppCommand, Handler, handlers, provideViewContext(), startRemotePolling(), poll(), ViewContext, waiting

### Community 78 - "Remote Control Backend"
Cohesion: 0.23
Nodes (3): {closure#1}(), RemoteControl, RemoteCommand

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
Cohesion: 0.18
Nodes (9): formatListDate(), formatLongDate(), long, short, startOfDay(), time, weekday, vDragMove (+1 more)

### Community 83 - "User Avatar Initials"
Cohesion: 0.19
Nodes (8): { getInitials }, Props, props, showAvatar, getInitial(), getInitials(), useInitials(), UseInitialsReturn

### Community 84 - "Notes Export"
Cohesion: 0.20
Nodes (8): {closure#2}(), {closure#3}(), {closure#5}(), {closure#6}(), {closure#7}(), {closure#8}(), {closure#1}(), BoardNote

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
Cohesion: 0.21
Nodes (4): {closure#1}(), {closure#1}(), {closure#2}(), SecurityTest

### Community 89 - "Alert and Badge Components"
Cohesion: 0.23
Nodes (8): class-variance-authority, props, alertVariants, AlertVariants, delegatedProps, props, badgeVariants, BadgeVariants

### Community 91 - "MCP Write Tools Tests"
Cohesion: 0.29
Nodes (8): DeleteFolder, {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), {closure#6}(), {closure#7}(), writer()

### Community 92 - "Claude Connector Tests"
Cohesion: 0.25
Nodes (4): {closure#1}(), {closure#3}(), {closure#5}(), connectedClient()

### Community 94 - "PHP Runtime Dependencies"
Cohesion: 0.20
Nodes (10): require, inertiajs/inertia-laravel, laravel/chisel, laravel/fortify, laravel/framework, laravel/mcp, laravel/passport, laravel/tinker (+2 more)

### Community 95 - "Passkey Registration"
Cohesion: 0.22
Nodes (6): @laravel/passkeys@^0.2.0, @laravel/passkeys, emit, name, { register, isLoading, error, isSupported }, showForm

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

### Community 108 - "Alert Error Display"
Cohesion: 0.29
Nodes (3): Props, props, uniqueErrors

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
- **57 thin communities (<3 nodes) omitted from report** — run `graphify query` to explore isolated nodes.

## Suggested Questions
_Questions this graph is uniquely positioned to answer:_

- **Why does `vue` connect `Alert & Breadcrumb UI` to `Avatar & Dropdown UI`, `Auth Form Inputs`, `Two-Factor Setup`, `Navigation Menu UI`, `Galaxy 3D View`, `Note Editor & Titles`, `Editor Toolbar Formatting`, `Voice Command Panel`, `Appearance & Theme Settings`, `Dialog Components`, `Pinboard View`, `Form Dialogs`, `Select Components`, `Checkbox & Menu Items`, `Sheet Components`, `Notes Index Page`, `App Shell & Recovery Codes`, `Frontend Dependencies`, `Settings Layout & Connector`, `NPM Package Config`, `OTP Input Components`, `Folder Tree & Transfer`, `Breadcrumbs & Header`, `Sidebar State Provider`, `Sidebar Navigation`, `Paragraph Reordering`, `Drag-and-Drop Moving`, `User Menu & Profile`, `Sidebar Folder Tree`, `Global Type Declarations`, `Admin System Page`, `Help Handbook Pages`, `Folder Colors & Dialog`, `Tooltip Components`, `App Sidebar Navigation`, `User Avatar Initials`, `Alert and Badge Components`, `Passkey Registration`, `App Shell Layout`, `Sheet UI Components`, `Current URL Composable`, `Skeleton Loading Components`, `Alert Error Display`?**
  _High betweenness centrality (0.113) - this node is a cross-community bridge._
- **Should `Alert & Breadcrumb UI` be split into smaller, more focused modules?**
  _Cohesion score 0.041075429424943986 - nodes in this community are weakly interconnected._
- **Why does `User` connect `User Model & Note Policy` to `Voice Command Parser`, `Board Controller Actions`, `Email Verification Tests`, `User Account Actions`, `Theme Tests`, `Folder Management Actions`, `MCP Note Tools`, `Handbook & Page Controllers`, `Remote & Galaxy Controllers`, `Server Tasks System`, `Board Tests`, `Note Tests`, `MCP Knowledge Access`, `Note Model`, `Auth Feature Tests`, `Import/Export Controllers`, `Model Factories`, `Folder Tests`, `Transactional Write Actions`, `MCP Notes Server`, `Update Script & Console`, `Password Reset Tests`, `MCP Server Tests`, `Voice Action Execution`, `Authentication Tests`, `Remote Control Backend`, `Notes Export`, `Security Settings Tests`, `MCP Write Tools Tests`, `Claude Connector Tests`, `Registration Tests`, `Handbook Loader and Config`, `User Factory`, `MCP Write Tool Base`, `Database Seeder`?**
  _High betweenness centrality (0.065) - this node is a cross-community bridge._
- **Should `Voice Command Parser` be split into smaller, more focused modules?**
  _Cohesion score 0.07242063492063493 - nodes in this community are weakly interconnected._
- **Why does `@lucide/vue` connect `Checkbox & Menu Items` to `Alert & Breadcrumb UI`, `Avatar & Dropdown UI`, `Auth Form Inputs`, `Two-Factor Setup`, `Navigation Menu UI`, `Galaxy 3D View`, `Note Editor & Titles`, `Editor Toolbar Formatting`, `Voice Command Panel`, `Appearance & Theme Settings`, `Dialog Components`, `Pinboard View`, `Form Dialogs`, `Select Components`, `Notes Index Page`, `App Shell & Recovery Codes`, `Frontend Dependencies`, `Settings Layout & Connector`, `NPM Package Config`, `OTP Input Components`, `Folder Tree & Transfer`, `Breadcrumbs & Header`, `Sidebar Navigation`, `Paragraph Reordering`, `Passkeys & Security Settings`, `User Menu & Profile`, `Sidebar Folder Tree`, `Admin System Page`, `Help Handbook Pages`, `Folder Colors & Dialog`, `App Sidebar Navigation`, `Note List Date Formatting`, `Sheet UI Components`, `Alert Error Display`?**
  _High betweenness centrality (0.028) - this node is a cross-community bridge._
- **Should `Board Controller Actions` be split into smaller, more focused modules?**
  _Cohesion score 0.08295625942684766 - nodes in this community are weakly interconnected._
- **Should `Avatar & Dropdown UI` be split into smaller, more focused modules?**
  _Cohesion score 0.048265460030165915 - nodes in this community are weakly interconnected._