# Laurel Smile Dentistry: Smile Gallery

**Live example:** https://kibromht.github.io/smile-gallery/

**WordPress plugin, one file:** [laurel-smile-gallery.zip](https://github.com/Kibromht/smile-gallery/releases/latest/download/laurel-smile-gallery.zip) (22 MB). It contains all 29 cases, their 190 photos and every caption and description.

## Install (about 5 minutes)

1. In WordPress, go to **Plugins → Add New Plugin → Upload Plugin**, choose `laurel-smile-gallery.zip`, then click **Install Now** and **Activate**.
2. Go to **Smile Gallery → Import Cases** and click **Import all cases**. This adds the 190 photos to the Media Library and the 29 cases as entries under **Smile Gallery → All Cases**. It runs one case at a time, so it doesn't time out, and takes about 3 minutes. Running it again only adds whatever is missing.
3. Put `[smile_gallery]` on the Smile Gallery page, using a Shortcode block or straight into the text.

If the host limits uploads to under 22 MB, unzip the file and copy the `laurel-smile-gallery` folder into `wp-content/plugins/` by SFTP. Then activate it and run the import as in step 2.

Requirements: WordPress 6.0 or later, PHP 7.4 or later. It has no dependencies and loads nothing from outside the site.

## What it does

**Featured Cases** is the first view: one case per treatment, in the order the practice chose (each case's *Featured position*).

**Select Treatment to View** is a menu that lists every case of the chosen treatment. Under a featured case, **View More** does the same for that case's treatment. Each view is a real address on the same page (`?lsg=single-tooth-implants`), so it can be linked to and indexed.

**Click for Step by Step Process** opens the case's pop-up. It has the teeth involved, the before and after photos, the four-part story, and every treatment step as a numbered photo with its caption. Any photo opens full size in a viewer with next and previous. A case that has only before and after photos opens straight in the viewer.

**One page per treatment:** `[smile_gallery treatment="single-tooth-implants"]` opens on that treatment. Add `menu="no"` to hide the menu on that page. The treatment slugs are listed under **Smile Gallery → Treatments**.

## Content is ordinary WordPress content

Each case is an entry (post type `lsg_case`). Its treatment is a term in the `lsg_treatment` taxonomy, and each term's *Menu order* sets the order of the menu. The case editor has these fields:

- the title, which is the line shown under the photos;
- the before and after photos, chosen from the Media Library;
- the teeth;
- the story: Before, What it's often like, What we did, After;
- the steps, each a photo and a caption, which can be put in any order;
- the Featured position;
- the Order within its treatment.

New cases are added the same way. **Smile Gallery → How to Use** in the dashboard repeats all of this.

The meta keys are documented at the top of `includes/content.php`.

## Styling

The gallery uses the theme's fonts and only sets its layout. Every class starts with `lsg-`. There are two colour variables you can set from the theme:

```css
.lsg, .lsg-dialog { --lsg-accent: #F46456; --lsg-dark: #454545; }
```

The layout adapts to the width of the column it's placed in: the menu sits beside the cases when there's room, and above them otherwise. For the side-by-side layout, place the shortcode in a wide or full-width container.

## Removing the plugin

Deactivating or deleting the plugin removes the gallery from the page. The cases and photos stay on the site on purpose, so nothing is lost by accident. Delete them under **Smile Gallery → All Cases** and **Media** if you no longer want them.

## Privacy

Every photo that shows a face has the eyes and nose blacked out, and every photo carries the © Laurel Smile Dentistry mark. Please keep both on any photo added later.

## In this repository

- `index.html`, `cases.js`, `website-cases.js`, `images/` and `images-web/`: the live example page.
- `wordpress-plugin/laurel-smile-gallery/`: the plugin's source code and `data/cases.json` (every case's text, in one file). The photos are in the release zip, not in this folder.
