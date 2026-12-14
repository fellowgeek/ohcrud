# Publish your first page

Use the built-in editor to publish a schedule at `/studio/`. You’ll add a component to a Markdown page, check draft visibility, then find its record in the admin panel. This example uses the [local installation](installation.md) and a level-1 administrator.

## Open a new URL

Sign in at `/login/`. On a fresh checkout, open `http://127.0.0.1:8000/studio/?action=edit`. For Compose use `https://ohcrud.test/studio/?action=edit`. A new path can return HTTP 404 while the editor is open. Saving creates the missing page.

Choose a path that has no matching file in `public/app/views/cms/` and no controller mapping. Use lowercase letters and a trailing slash. Keep the path stable because the save handler looks up the record by URL. If you already have a `/studio/` page, use another unused path throughout the exercise.

## Save a draft

Enter **Studio hours** as the title. Select the **focus** theme, **index** layout and **Draft** status. Paste the following into the editor, leaving a blank line on either side of the component marker.

```markdown
# Studio hours

Drop by the **workshop** on Friday.

## This week

- 10 am — Open studio
- 2 pm — Printmaking demo
- 4 pm — Portfolio reviews

[[MyComponent|name=Ada]]
```

Press **Save** below the editor. It posts to `/ohcrud/pages/save/` and returns to the normal page URL. A draft shows a 404 here, even to its author. Reopen `/studio/?action=edit` to keep working. A new public page has permission `-1`. Draft status is a publishing control, so set up an access policy separately for private content.

## Publish and check

Set **Status** to **Published** and save again. The editor screenshot shows the example values just before saving.

![The ohCRUD editor showing Studio hours, focus, index, Published and the sample Markdown](../assets/editor.png)

Open `/studio/` in a private window, or run these checks in a second terminal without a session cookie.

```sh
curl -sS -o /dev/null -w '%{http_code}\n' http://127.0.0.1:8000/studio/
curl -fsS http://127.0.0.1:8000/studio/ | grep -F 'Hello, Ada!'
```

Expect HTTP 200 and a greeting. The heading comes from Markdown, the browser title comes from the Title field, and the greeting comes from `public/app/components/MyComponent.php`. The server expands component markers when it renders the page. A Markdown-only preview cannot reproduce that PHP step.

## Find the saved row

Open `/?action=tables&table=Pages` as the administrator. Find `/studio/` in **URL**, select the row and inspect its fields. Look for `STATUS = 1` and `PERMISSIONS = -1`. Use the column picker if a field is hidden. Prefer the editor for changes to rich content so the page-save checks run.

To remove your example from public view, open its editor, switch back to **Draft** and save. Check the anonymous URL again. The separate Delete/Restore control changes status. Restoring can publish content immediately.

## Extend the page

- Replace the greeting with your [own component and template](components.md).
- Add shared content with [page embeds](pages.md#markdown-embeds-and-dynamic-content).
- Select a [custom theme](themes.md) for this URL without changing other pages.
- Use a [file-backed PHP view](quickstart.md#3-add-a-rendered-page) for a page that travels with the application code.
