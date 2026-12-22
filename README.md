# Plandalf for MODX Revolution

Put a Buy button, an inline Checkout or a Deadline timer in a resource or template. Sellers need a [Plandalf account](https://plandalf.com). Checkouts are [Free for your first $2k in sales](https://plandalf.com/pricing).

## Install on Revolution 2.8 or 3.x

Download `plandalf-1.0.0-pl.transport.zip` from the [latest release](https://github.com/plandalf/plandalf-modx/releases/latest). Open **Extras > Installer**, click the arrow beside **Download Extras**, choose **Upload a package** and pick the file. Then click **Install**. You can also copy the file into `core/packages/` and choose **Search Locally for Packages**. The installer enables PlandalfScript and registers all three snippets. See the [MODX instructions](https://docs.modx.com/3.x/en/building-sites/extras).

In System Settings filter by namespace `plandalf`.

* `plandalf.host` defaults to `admin.plandalf.dev`. For Deadline timers enter your own shop host, such as `acme.plandalf.dev`. Use a single subdomain with no scheme, port or path. MODX can save arbitrary text here. An invalid host disables the script.
* `plandalf.mode` defaults to `live`. Use `test` for testing. Anything else uses live mode.
* `plandalf.sitewide` defaults to No. Choose Yes to load the script on every HTML page.

Clear the MODX cache after changing settings so cached snippet output uses the new default.

## Use

Replace the example slugs with your own. Paste the tags into the source of a resource or template.

```html
[[PlandalfCheckout? &slug=`course` &label=`Join the course` &class=`btn btn-primary` &frame=`modal` &mode=`test`]]
[[PlandalfEmbed? &slug=`course` &mode=`test`]]
[[PlandalfTimer? &slug=`launch` &frame=`inline`]]
```

The button defaults to Buy now and uses your theme's CSS. Change `class` to match the theme. Button frames are modal (default), slideout, bottom and fullscreen. Optional `size` and `promo` pass the Checkout size and Deadline timer slug to the script. Timer frames are inline (default), bar and banner. Remove the mode override to use the site default.

## Browser requests

By default, on HTML pages containing these elements the visitor's browser loads one asynchronous script from `https://<host>/js/plandalf-sdk.js`. Sitewide loading also includes pages without elements. The Extra makes no server requests to Plandalf and stores no account data or API keys. If your site has a content security policy, allow everything listed under [Content security policy](https://plandalf.com/docs/help/troubleshooting#csp), because the checkout also loads Stripe, PayPal and fonts.

The setup guide with screenshots is at [plandalf.com/docs/websites/modx](https://plandalf.com/docs/websites/modx).

## Test before you sell

Test needs your site's address in Plandalf under **Settings → Advanced → Test domains**, and a Stripe test account. Without both, buyers get a live checkout even when the mode is Test. Look for the yellow **Test mode** strip before you pay with a test card. See [Test mode](https://plandalf.com/docs/get-started/test-mode).

## Development

Run `php tests/run.php`. Build with PHP 8.3 and a local MODX 2.8 installation using `php build.php /absolute/path/to/modx`. This writes the transport archive in the project root and in the build site's packages directory. Use a disposable build site. With the installed local fixtures, run `./sandbox.sh 3` or `./sandbox.sh 2` and open http://127.0.0.1:18692/ or /?id=2 for the plain page. The fixtures and their database are local only.

Licensed under GPL-2.0-or-later. See LICENSE.
