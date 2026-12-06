# Importing recipes as JSON

> **Ringkasan (Bahasa Indonesia).** Resep bisa diimpor sebagai JSON yang dibuat AI dari foto,
> PDF, screenshot, atau teks. Di backend buka **Recipes → Import recipe**, salin prompt, tempel
> ke chat AI bersama resepnya, lalu tempel jawaban JSON-nya. Nilai yang belum dikenal dicocokkan
> di langkah berikutnya (pilih data yang ada, atau buat baru bila punya hak). Satu berkas berisi
> tepat satu resep; gambar hanya sebagai Base64 data URI.

A recipe can be imported as JSON. Any AI can produce that JSON from a photo, PDF,
screenshot or text.

## Workflow

1. In the backend, open `Recipes → Import recipe`.
2. In the first step, copy the instruction with **Copy prompt**. It also lists the
   categories, units, ingredient attributes, tags and cookbooks that already exist.
3. Paste the instruction into an AI chat and attach the recipe as a photo, PDF or text.
4. Paste the AI's JSON answer into the second step.
5. The third step lists every value that could not be matched to an existing row. For each
   value you may pick an existing entry; administrators may create the value instead.
   Anyone may create cookbooks and categories; foods, units, tags and ingredient attributes
   only administrators.
6. The last step shows a summary. After the import the recipe opens for editing.

## Why foods are not part of the prompt

The food table grows with every recipe and would dominate the prompt. Categories, units,
attributes, tags and cookbooks are small, mostly closed sets and are included. The AI writes
food names freely; on import they are matched by name, with similarity suggestions.

Singular and plural forms are matched for English ("eggs" / "egg", "tomatoes" / "tomato",
"berries" / "berry") and for Indonesian reduplication ("telur-telur" / "telur"). If several
rows match the same forms, nothing is matched automatically.

Every list is limited to 200 entries. When a list is cut, the prompt says so.

## The prompt

The instruction is built at runtime by `App\Services\RecipeImport\ImportPromptBuilder`, so
it never drifts from the schema that is actually validated. The schema itself lives in
`App\Services\RecipeImport\RecipeJsonSchema`.

To view the current prompt outside the backend:

```bash
ddev artisan tinker --execute="echo app(App\Services\RecipeImport\ImportPromptBuilder::class)->build();"
```

On Laragon use `php artisan` instead of `ddev artisan`.

## Export

On a recipe's edit page, **Export as JSON** produces a file in the same format. It can be
imported again unchanged, for example to copy a recipe into another cookbook. Images are
left out of the export by default.

## Limits

- Exactly one recipe per file.
- Images only as Base64 data URIs, no URLs. JPEG, PNG, WebP and GIF up to 5 MB are allowed,
  at most 10 images.
- Ratings are not imported.
- A recipe with the same name in the same cookbook is rejected.
