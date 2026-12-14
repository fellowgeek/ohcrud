# Show a record on a page

Connect the [Notes model](models.md) to a reusable CMS component. You’ll reuse the same publication rule as the public API, render the title safely, and attach a stylesheet only to pages that include the component.

## Prepare a note

Finish the Notes tutorial first. You need its migration, `mNotes::findPublished()`, a running site and one public note. Use the ID returned by `/notes/add/`. The example below uses `1`. Confirm that `/notes/show/?id=1` returns a title before debugging the CMS.

Create the component directories from the framework root.

```sh
mkdir -p public/app/components/Note/views public/app/components/Note/css
```

## Read through the model

Create `public/app/components/Note/Note.php`. Marker parameters are strings. Reject an invalid ID before querying. Keep the distinction between a failed query and a row the reader cannot see.

```php
<?php
namespace app\components\Note;

// Prevent direct access to this class.
if (isset($GLOBALS['OHCRUD']) == false) { die(); }

// Render one public note on the current CMS page.
class Note extends \app\components\Component {

    // Reuse the model's publication rule without calling the HTTP controller.
    public function output($parameters = []) {
        $id = filter_var($parameters['id'] ?? null, FILTER_VALIDATE_INT);
        if ($id === false || $id < 1) {
            $this->content->html = '';
            return;
        }

        $notes = new \app\models\mNotes();
        $note = $notes->findPublished($id);
        if ($notes->success === false) {
            $this->content->html = '<p>Notes are temporarily unavailable.</p>';
            return;
        }
        if ($note === false) {
            $this->content->html = '';
            return;
        }

        // Hand only the display value to the local template.
        $this->variables = ['title' => $note->TITLE];
        $this->includeCSSFile('/app/components/Note/css/note.css', 20);
        $this->content->html = $this->loadView(
            'app/components/Note/views/NoteView.phtml'
        );
    }
}
```

The model opens its own connection. One query per marker is reasonable for a single featured note. For a full list, add a query returning multiple rows to the model and loop in one view. A component can appear several times on a page, so it should perform no writes.

## Add the view and styles

Create `public/app/components/Note/views/NoteView.phtml`. The title comes from stored user input. Escape it where it becomes HTML.

```php
<?php
// Prevent direct access to this template.
if (isset($GLOBALS['OHCRUD']) == false) { die(); }
?>
<aside class="featured-note">
    <strong>Studio update</strong>
    <p><?php print($this->escapeHTML($title)); ?></p>
</aside>
```

Save the following in `public/app/components/Note/css/note.css`. Scope the rules to this component so they leave the rest of the theme alone.

```css
.featured-note {
    margin-block: 1.5rem;
    padding: 1rem;
    border: 1px solid currentColor;
}

.featured-note p {
    margin-bottom: 0;
}
```

## Place it in the CMS

On the [Studio hours page](publish.md), open `/studio/?action=edit`. Put the marker on its own line, leaving blank lines around it. Replace `1` with your actual ID. Save as Published.

```text
[[Note/Note|id=1]]
```

In a private window, visit `/studio/`. The saved title should appear below **Studio update**. View the HTML and look for the stylesheet, or a bundle if minification is enabled. The theme needs both `{{CMS:CONTENT}}` and `{{CMS:STYLESHEET}}`.

## Check the boundaries

| Try this in a test installation | What to expect |
| --- | --- |
| Replace the ID with `abc` | The component emits no content. Other page text remains visible. |
| Request an ID that does not exist | The API returns 404. The page omits that component. |
| Set the note’s `STATUS` to 0 in a disposable database | Both the anonymous API and the component stop returning the title. |
| Create a note titled `A & B < C` | The page displays the literal title. The HTML source contains escaped characters. |
| Include the same marker twice | Two notes render, but the CSS path is collected once. |

For private records, check the user before loading data and include the owner or tenant in the query. Restricting only the containing page would still leave other pages free to call the installed component. Review the [authorization rules](components.md#data-and-authorization).
