# AGENTS.md

## Project overview

**ETLCore** (`boutdecode/etl-core-bundle`) is a **framework-agnostic PHP library** providing a configurable ETL (Extract / Transform / Load) pipeline engine: domain model, middleware chains, CQS contracts and Flow-PHP based steps.

- Namespace: `BoutDeCode\ETLCoreBundle\` (kept for backward compatibility)
- Test namespace: `BoutDeCode\ETLCoreBundle\Tests\`
- PHP: `>= 8.3`
- Allowed runtime dependencies: `flow-php/*`, `psr/log`, `webmozart/assert`, `symfony/yaml`, `symfony/expression-language`. Nothing else from a framework.
- The Symfony integration (bundle, DI extension, compiler passes, service/package YAML, Messenger, Scheduler, Workflow, Console, Mailer, Doctrine, API Platform) lives in `boutdecode/etl-bundle` (`BoutDeCode\ETLBundle\`). The config tree key is still `boutdecode_etl_core`.

This is a **library**: no bundle class, no `bin/console`, no `.env`, no `config/` directory, no `Resources/`. Do not add any of those.

---

## Source layout

```
src/
├── Core/Domain/                    # Pipeline, Step, Workflow models, Context DTO, persister/provider/factory contracts
├── ETL/
│   ├── Domain/                     # Step abstractions, StepResolver, #[AsExecutableStep]
│   └── Infrastructure/Step/        # Flow-PHP based Extractor / Transformer / Loader steps
├── Run/
│   ├── Domain/                     # PipelineRunner, Middleware chains and CycleLife, PipelineWorkflow, ExpressionScheduler, Logger contract
│   ├── Application/                # Run command handlers
│   └── Infrastructure/Console/     # WorkflowFileLoader (JSON/YAML)
├── CQS/Application/                # CommandBus / QueryBus contracts, handlers, Logger contract
├── Statistics/                     # Domain, Application and PipelineStatisticMiddleware
└── Notifications/                  # Domain and NotificationMiddleware
```

---

## Architectural rules

### Namespace
- **All** classes under `src/` must use namespace `BoutDeCode\ETLCoreBundle\...`
- **All** test classes under `tests/` must use namespace `BoutDeCode\ETLCoreBundle\Tests\...`
- Never use `App\` or any other root namespace.

### DDD layer boundaries
- Interfaces and abstract base classes live in `*/Domain/Model/` or `*/Domain/`.
- Concrete implementations live in `*/Infrastructure/`.
- The `Application/` layer holds command/query handlers and orchestration only — no Doctrine, no HTTP.
- `Domain/` layers must not depend on `Infrastructure/` layers.
- The `Context` DTO (`Core\Domain\DTO\Context`) is the sole object passed between steps.

### Library rules
- Do **not** import `Symfony\Component\*` (except `Yaml` and `ExpressionLanguage`), `Doctrine\*` or any other framework namespace in `src/`. Framework adapters belong in `boutdecode/etl-bundle`.
- Do **not** create a `Kernel.php`, a bundle class, `config/`, `public/`, `.env` or any application scaffolding.
- Do **not** reference `Sylius\Resource\*` or `Sylius\Component\*`.
- All `declare(strict_types=1);` must be present at the top of every PHP file.

### CQS
- Commands modify state, return `void`.
- Queries read state, return data.
- Implement `AsyncCommand` or `AsyncQuery` to mark a message as asynchronous; the bus implementation (etl-bundle: Messenger) decides how.
- Handler classes implement `CommandHandler` or `QueryHandler`; etl-bundle registers them on the right bus.

### Middleware
- Implement `BoutDeCode\ETLCoreBundle\Run\Domain\Middleware\Middleware`.
- etl-bundle tags them with `boutdecode_etl_core.pipeline_middleware` (pipeline-level) or `boutdecode_etl_core.step_middleware` (step-level).
- Use `priority` to control ordering (higher runs first). Built-in range: -100 to 100.

### ETL steps
- Extend `AbstractExtractorStep`, `AbstractTransformerStep`, or `AbstractLoaderStep`.
- etl-bundle tags every `ExecutableStep` implementation `boutdecode_etl_core.executable_step`.
- Steps communicate exclusively through `Context::getInput()` / `Context::setResult()` / `Context::getConfigurationValue()`.

---

## Setup

```bash
composer install
```

No database, no server, no `.env`, no framework needed.

---

## Testing

**Always run all three quality checks before finishing a task.** All must pass with zero errors.

### 1. Code style — ECS

```bash
composer ecs
# or
./vendor/bin/ecs check
```

### 2. Static analysis — PHPStan

```bash
composer phpstan
# or
./vendor/bin/phpstan analyse --no-progress
```

### 3. Tests — PHPUnit

```bash
# All tests
composer test

# Unit tests only (fast — no I/O)
composer test:unit
# or
./vendor/bin/phpunit --colors=always --testsuite=Unit

# Integration tests only
composer test:integration
# or
./vendor/bin/phpunit --colors=always --testsuite=Integration
```

- `phpunit.dist.xml` is configured with `failOnDeprecation`, `failOnNotice`, `failOnWarning` — all three must pass.
- Current baseline: **243 unit tests, 3 integration tests, 0 failures**.

### Test conventions
- One test class per source class, mirroring the `src/` structure under `tests/Unit/` or `tests/Integration/`.
- Use PHPUnit mocks (`$this->createMock()`) for all external dependencies.
- No `App\` FQCNs anywhere in test files — always use the full `BoutDeCode\ETLCoreBundle\` namespace, including inside `assertInstanceOf(\BoutDeCode\ETLCoreBundle\...\Foo::class, ...)` calls.
- Tests must not depend on a running database, network, or filesystem (unit suite).

---

## Code style

- PSR-12 code style.
- `declare(strict_types=1);` on every PHP file.
- PascalCase for classes; camelCase for methods and variables.
- Explicit suffixes: `Command`, `Query`, `Handler`, `Step`, `Factory`, `Middleware`, `Repository`.
- Explicit prefixes for base classes: `Abstract`, `Default`.
- Type hints everywhere — no `mixed` unless unavoidable, no untyped properties.
- PHPDoc only when the type system cannot express the information (e.g. `@param array<string, mixed>`).

---

## Service configuration

Services are wired by `boutdecode/etl-bundle` (`src/Resources/config/core_services.yaml`, `services.yaml` and `core_prototype.php`). Bus ids, tag names and parameters (`boutdecode_etl_core.*`) are defined there. When adding a built-in middleware to the core, register it with its tag and priority in etl-bundle's `core_services.yaml`.

---

## What NOT to do

- Do not add `symfony/security-*` or any UI bundle (`SyliusAdminUiBundle`, `TwigBundle` for admin, etc.) as a dependency.
- Do not commit `.env`, `var/`, `public/`, `config/` (app-level), or migration files.
- Do not introduce coupling between `ETL/`, `Run/`, and `CQS/` submodules at the domain level — they communicate only through interfaces defined in `Core/`.
- Do not use `sleep()`, real HTTP calls, or real filesystem writes in unit tests.
