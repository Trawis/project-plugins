# Common template

Both apps have the same documents, headings and source folders. Only the business part differs.

- To start an app or to move an old document, copy the file from this folder and replace the parts in `<angle brackets>`.
- To compare an app with the template, run `python3 template/tools/check-structure.py <app folder>`. With `--docs-only` it skips the source folders.
- `structure.json` lists the files and folders. Change it together with both apps.
- Topics that only one app has go to `docs/project/business/`, decisions to `docs/project/designs/`.
