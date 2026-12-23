# Osoitehaku

A WordPress plugin that lets visitors check whether internet is available at their address.

They type a street address and get suggestions after 7 characters. Clicking one opens a popup:

> Internet-yhteys on saatavilla osoitteeseen **Hämeentie 5, 00530 Helsinki**. Pyydä tarjous [tästä](#).

The addresses come from a CSV file that you import. Millions of rows are fine.

Needs WordPress 6.2 and PHP 7.4, or later.

## Install

1. Build the zip from a clone of this repo:

       git archive --prefix=osoitehaku/ -o osoitehaku.zip HEAD

2. In WordPress, go to Plugins > Add New > Upload Plugin, choose the zip and activate it.

To update, upload a new zip the same way and let WordPress replace the old one. The addresses and settings stay.

## Set up

Everything is under **Settings > Osoitehaku**.

### 1. Set the form link

Enter the address of your quote form page and save. This is where "tästä" in the popup leads.

### 2. Import the addresses

1. Choose the CSV file. A preview of the first rows appears.
2. Untick "The first row is column names" if your file has no header row.
3. Write how to build an address from the columns. `{1}` is the first column, `{2}` the second and so on.
4. Check that the result under the field looks right, then start the import.
5. Keep the page open until it says it is done.

For example, with this file:

    katu;numero;postinumero;kunta
    Hämeentie;5;00530;Helsinki

| Format | Result |
| --- | --- |
| `{1} {2}` | Hämeentie 5 |
| `{1} {2}, {4}` | Hämeentie 5, Helsinki |
| `{1} {2}, {3} {4}` | Hämeentie 5, 00530 Helsinki |

Start with the street name, because the search matches from the beginning of the address. Include the city if the same street name exists in several places, otherwise those addresses are merged into one.

### 3. Add the search to a page

Put this shortcode where you want the search field:

    [osoitehaku]

In the block editor, use the Shortcode block.

## Replace the addresses

Import a new file. It replaces all the old addresses, so it has to contain every address and not only the new ones. The old ones stay in use until the import is done, also if it fails halfway.

## CSV files

- Columns can be separated by comma, semicolon, tab or `|`. This is detected from the first row.
- UTF-8 and Windows-1252 (common from Excel) both work.
- One address per row. Duplicates are skipped.
- Addresses longer than 190 characters are cut.
- The file is sent in 512 kB pieces, so the upload limit of your host should not matter.

## If something is wrong

**No suggestions appear.** Check that Settings > Osoitehaku shows more than 0 addresses, and that you typed at least 7 characters from the start of the address.

**"Haku ei onnistunut" appears.** The search uses the WordPress REST API. Some security plugins block it for visitors, so allow `osoitehaku/v1/search`.

**The import stops.** Reload the page and start it again. Nothing is lost.

## Change things

- Number of characters and suggestions: `OSOITEHAKU_MIN_LETTERS` and `OSOITEHAKU_MAX_RESULTS` in `osoitehaku.php`. An update overwrites these.
- Looks: `assets/search.css`, or override `.osoitehaku` in your theme.

## Uninstall

Deleting the plugin in WordPress also deletes the addresses and settings. Deactivating it keeps them.

## License

GPL 2.0 or later.
