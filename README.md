# Osoitehaku

A WordPress plugin that lets visitors check whether internet is available at their address. It suggests addresses after 7 characters. Clicking one opens a popup with a link to your quote form.

## Install

1. Upload the zip under Plugins > Add New > Upload Plugin and activate it.
2. Go to Settings > Osoitehaku and set the address of the form page.
3. Choose the CSV, check the preview and start the import.
4. Put `[osoitehaku]` on a page.

## CSV

- Separated by comma, semicolon, tab or `|`. UTF-8 or Windows-1252.
- The address can be in one column or several. `{1} {2}, {3} {4}` joins the first four columns into "Hämeentie 5, 00530 Helsinki".
- One address per line. Duplicates are skipped.
- The file is sent in 512 kB pieces, so the upload limit of the host does not matter. Keep the page open during the import.
- A new import replaces all old addresses once it has finished.

## Build the zip

    git archive --prefix=osoitehaku/ -o osoitehaku.zip HEAD

## Good to know

- The search matches from the start of the address, so the format should begin with the street name.
- The number of characters and suggestions are constants at the top of `osoitehaku.php`.
- Deleting the plugin also deletes the addresses.
