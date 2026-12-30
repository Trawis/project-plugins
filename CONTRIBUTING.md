# Contributing

1. Start from an updated `main` and use a `feature/<short-kebab-description>` branch with a focused pull request back to `main`.
2. Read [.agents/project.md](.agents/project.md). It says what belongs in the base and what stays in an app.
3. Change a plugin together with its tests, its texts in both languages and the changelog.
4. Run `composer check` and report anything that was not run.
5. Don't publish a tag or add publishing automation without the owner's approval.

Agent guidance comes from [Repo Seed](https://github.com/Trawis/repo-seed) and is managed by `scripts/sync-docs.py`. Do not hand-edit managed files or `.repo-seed-state.json`; change project facts in `.agents/project.md` or a scoped `AGENTS.md`.
