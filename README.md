# ohCRUD 3.0 website

This independent `gh-pages` branch contains the complete static site. Start with the [homepage](index.html), [documentation](guide/index.md), [agent guide](guide/agents.md) or [text index](llms.txt). The PHP application and its installation scripts live on the [framework branch](https://github.com/fellowgeek/ohcrud/tree/master). The examples and API reference cover [version 3.0](https://github.com/fellowgeek/ohcrud/tree/2fe40243250729641ab14bf1793f63b2ce491a6d).

## Preview

Run a local static server from this checkout.

```sh
python3 -m http.server 8000 --bind 127.0.0.1
```

Open [the local site](http://127.0.0.1:8000/). Use Ctrl+K, ⌘K or / to search. The checked-in files work without a build. Use localhost or HTTPS for the clipboard buttons.

## Publish to GitHub Pages

1. Push the branch when you are ready to publish.

   ```sh
   git push -u origin gh-pages
   ```

2. In the repository’s **Settings → Pages**, choose **Deploy from a branch**. Select **gh-pages** and **/(root)**, then save. See [GitHub’s publishing instructions](https://docs.github.com/en/pages/getting-started-with-github-pages/configuring-a-publishing-source-for-your-github-pages-site).
3. Open the published address shown in Pages. Check the installation guide, search for a route, and try a Markdown download.

The site uses relative links, local fonts and a local search index. Keep `.nojekyll` and the generated files in the branch root. GitHub Pages serves the site directly. It needs no PHP, database, package installation or build workflow.

The sitemap and absolute links in the text files assume [the default project URL](https://fellowgeek.github.io/ohcrud/). If you use a custom domain or a fork, set `SITE_URL` to the complete public base URL, including any project path, before rebuilding and testing.

## Edit and rebuild

Use a current Node.js LTS release and npm for authoring. From this checkout, install the locked development dependencies, build and check the output.

```sh
npm ci
npm run build
npm test
git diff --check
```

| To change | Edit |
| --- | --- |
| A guide or code sample | `guide/*.md`, beginning with a single level-one title |
| Guide order, groups, summaries or site URL | `tools/chapters.mjs` |
| The homepage or interactive drawing | `tools/home.mjs` and `tools/assembly.svg` |
| Shared navigation and article markup | `tools/layout.mjs` and `tools/markup.mjs` |
| Styling, responsive layout and browser behavior | `assets/site.css` and `assets/site.js` |
| Generated artifacts or checks | `tools/build.mjs` and `tools/check.mjs` |

Link between guides with relative Markdown links. The build rewrites these to HTML for browsers and absolute links in the complete [text bundle](llms-full.txt). The same Markdown files are available individually for agents. When changing setup instructions, review the homepage command block, which uses the installation guide’s shell examples.

Commit the sources and regenerated `index.html`, `docs/*.html`, `assets/search-index.js`, `llms.txt`, `llms-full.txt` and `sitemap.xml` together. Tests check the generated pages against their sources, local assets, section links, search targets, sitemap and agent editions. Also preview narrow and wide layouts, keyboard navigation, copy and download actions, and the page with JavaScript disabled. Verify framework examples in a disposable application checkout.

## Credits

The framework, blue Oh logo and adapted framework documentation come from [ohCRUD](https://github.com/fellowgeek/ohcrud) under the [MIT license](LICENSE). The editor, table browser and settings screenshots use a sample installation with fictional content. Font licenses are in [assets/fonts](assets/fonts/). The [Lucide license](assets/icons-license.txt) covers the inline icons.
