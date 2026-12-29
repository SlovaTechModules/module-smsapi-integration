# SMSAPI Integration for Magento 2

Tells your customers about their orders by SMS, through your own [SMSAPI](https://www.smsapi.com) account: when the order is placed, when it ships, and when it gets a status you choose. Free and MIT-licensed.

It is also the connection for your own modules: one PHP service sends any other message, such as a login code or a delivery notice.

It is made by [Slova](https://slova.tech), not by SMSAPI. You need an SMSAPI account; the messages are charged by SMSAPI.

![An order in the admin: its comments list the three SMS the customer received, for the new order, the packing and the shipment](docs/images/order-comments.png)

## SMS about orders

They are off after the installation. You switch them on, all or only some of them, for the whole store or for one store view.

| SMS | When it is sent | Standard text |
|---|---|---|
| New order | When Magento confirms the order; with an online payment, after the payment | *Thank you for your order no. 000000123, total $49.00. Main Store* |
| Shipment | For every shipment, with the carrier and the tracking number | *Your order no. 000000123 from Main Store is on its way. DPD 80123456* |
| Order status | When an order gets a status from your list, your own statuses included | You write the text for each status |

- **Your own texts,** with the order number, the customer's name, the total, the status, the store name, the carrier and the tracking number. A placeholder that does not exist is refused when you save, so no customer receives it.
- **In the language of the store view.** The standard texts come in nine languages and usually fit in one SMS.
- **Once.** An order gets each SMS a single time, however often it is saved, by whichever button, courier or import.
- **It never slows down or stops the checkout.** The SMS is written down with the order and a cron job sends it, within a minute or two.
- **The tracking number may come later.** If the courier gives it after the shipment is created, the SMS waits for it up to one hour.
- **It survives a bad moment.** With no credit or no answer from SMSAPI, it tries again for up to a day. An SMS about something that is no longer true, such as an order canceled in the meantime, is not sent.
- **You see it in the order.** The comments of the order say what was sent, or why it was not.
- **Orders that must stay quiet** can be left out by payment method, for example those of a marketplace that writes to the customer itself.
- **Store pickup:** an order collected from the shop gets no "on its way" SMS.

![Order SMS in the settings: a switch for new orders and one for shipments, each with its own text](docs/images/order-sms.png)

## What else it does

- **Accounts on smsapi.ro, smsapi.pl, smsapi.bg and smsapi.com.** Each site has its own address and its own tokens; you choose yours from a list. A different account per website is possible.
- **Check Connection** shows the balance and the active sender names, or says in plain words what is wrong: a token that is not accepted, no credit, a server address the account does not allow.
- **Send a Test SMS** to a number you type, from the settings page.
- **Phone numbers of every country, as people write them.** `0722 123 456`, `+40 722-123-456` and `0040722123456` all reach the same phone. Each country has its own rules (a 0 in front in Germany, 06 in Hungary, nothing in Poland), and the module follows them with Google's libphonenumber, the library Magento already uses for its own payments.
- **Stores that sell in several countries.** A number without a country code is read by the rules of the country in the order address.
- **Fewer SMS for the same text.** One letter such as ă, ș or ł cuts an SMS from 160 characters to 70. The module sends the plain letter instead; you can turn this off. Texts in Cyrillic, Greek, Arabic or other alphabets are sent exactly as you write them.
- **Admin in nine languages:** English, Bulgarian, French, German, Greek, Italian, Polish, Romanian and Spanish.
- **A second try, never a second message.** If SMSAPI does not answer in time, the module tries once more, on SMSAPI's backup address where there is one, and asks SMSAPI to refuse the message if it already has it.
- **Low balance notice** in the admin notifications, below the number of points you choose.
- **Test mode:** SMSAPI checks the messages, delivers nothing and charges nothing.
- **A log without private data** in `var/log/slova_smsapi.log`: the last four digits of the number, the cost and the error. Never the text, which may hold a login code.

## Requirements

| Requirement | Supported |
|---|---|
| Magento Open Source / Adobe Commerce | 2.4.8 and 2.4.9 |
| PHP | 8.3 – 8.5 |
| Theme | any; the module has no storefront pages |
| PHP library | `giggsey/libphonenumber-for-php` 9, already part of a standard Magento installation |
| SMSAPI | an account and an API token |
| Cron | Magento's cron jobs must run, for the SMS about orders and the low balance notice |

## Installation

```bash
composer require slova/module-smsapi-integration
bin/magento module:enable Slova_Smsapi
bin/magento setup:upgrade
bin/magento setup:di:compile          # production mode
bin/magento cache:flush
```

## Setting it up

1. In the SMSAPI customer portal, open **OAuth Tokens** and create a token with access to SMS, sender names and profile.
2. In Magento, open **Stores > Configuration > Slova > SMSAPI**. Choose the site of your account, paste the token, set **Enable SMS Sending** to Yes and save.
3. Click **Check Connection**. You should see your balance.
4. Type your own number and click **Send a Test SMS**.
5. Open **Order SMS**, set **Send SMS About Orders** to Yes, read the standard texts and write your own if you prefer.

On a copy of your store, such as a staging site, set **Test Mode** to Yes or switch the module off: with real orders in the database, it would write to real customers.

### SMSAPI account

| Setting | What it does |
|---|---|
| Account On | The SMSAPI site where you opened the account. |
| API Token | Stored encrypted; left out of the files written by `app:config:dump`. |
| Sender Name | A sender name that is active in your account. Empty = the default one of the account. |
| Country of Local Numbers | The country of phone numbers written without a country code. None chosen = the country of the account or, on smsapi.com, the default country of the store. |
| Replace Diacritics | Sends plain letters instead of ă, ș, ł and others. On by default. A text that also has Cyrillic, Greek or an emoji is left as it is: it needs the 70-character form anyway. |
| Test Mode | SMSAPI checks the messages but delivers nothing. |
| Warn Me Below (Points) | The balance under which the notice appears. 0 = no notice. |

![The settings of the account, with the balance and the active sender name after Check Connection](docs/images/account.png)

### Order SMS

| Setting | What it does |
|---|---|
| Send SMS About Orders | Switches all of them on or off. Off by default. |
| New Order, Shipment | Switches one kind on or off. |
| Text for a New Order, Text for a Shipment | Your own text. Empty = the standard one, shown under the field. |
| Order Statuses | The statuses that send an SMS, each with its text. |
| No SMS for These Payment Methods | Orders paid this way get no SMS at all. |

| In a text | Becomes |
|---|---|
| `{order_number}` | The order number |
| `{first_name}`, `{last_name}` | The name of the customer |
| `{total}` | The total of the order, with its currency |
| `{status}` | The name of the order status |
| `{store}` | The store name from **Stores > Configuration > General > General > Store Information**, or the name of the store when that one is empty |
| `{tracking}` | The carrier and the tracking number, e.g. *DPD 80123456* |
| `{carrier}`, `{tracking_number}` | The two on their own |

![Two order statuses in the settings, each with its own SMS text](docs/images/order-statuses.png)

The SMS goes to the phone number in the shipping address, or in the billing address when there is none. One SMS holds 160 characters, or 70 when the text is in Cyrillic, Greek or another alphabet; SMSAPI charges a longer text as several SMS.

A new SMSAPI account may be limited to the phone number it was opened with, until SMSAPI activates it. The module tells you when that is the reason.

## For developers

Ask for `Slova\Smsapi\Api\SmsSenderInterface` in your constructor:

```php
use Slova\Smsapi\Api\SmsSenderInterface;

public function __construct(private readonly SmsSenderInterface $smsSender)
{
}

public function notify(\Magento\Sales\Model\Order $order): void
{
    $address = $order->getShippingAddress() ?? $order->getBillingAddress();
    $result = $this->smsSender->send(
        (string) $address->getTelephone(),
        'Your order is on its way.',
        (int) $order->getStoreId(),
        $address->getCountryId()
    );

    if (!$result->isSent()) {
        // $result->getErrorCode(), $result->getErrorMessage()
    }
}
```

The last two arguments are optional: the store whose settings to use, and the country of a number written without its country code. A fifth one, an id of your own (letters and digits, at most 255), makes sure that the same message is not sent twice in 24 hours, when your code may try again.

`send()` never throws. It waits for SMSAPI's answer, normally well under a second and about 14 seconds at worst, so send from a cron job or a queue when the customer does not need the message at once.

From the command line:

```bash
bin/magento slova:smsapi:status                      # balance and sender names, sends nothing
bin/magento slova:smsapi:send 0722123456 "Hello"     # sends one SMS
```

Add `--store=<id>` to use the settings of one store, and `--country=DE` when the number has no country code and is from another country than the one in the settings.

## Uninstalling

```bash
bin/magento module:uninstall Slova_Smsapi --remove-data
```

This removes the package, its settings with the token, and its only table, `slova_smsapi_order_sms`. The comments in your orders stay.

## Support and license

Bugs and questions: open an issue on [GitHub](https://github.com/SlovaTechModules/module-smsapi-integration/issues), or write to [contact@slova.tech](mailto:contact@slova.tech). Installation and setup by us, if you prefer: [slova.tech/modules/smsapi-integration](https://slova.tech/modules/smsapi-integration/). Questions about your SMSAPI account, credit or sender names go to SMSAPI.

MIT — see [LICENSE](LICENSE). © 2026 Carusel Multimedia SRL, trading as Slova. SMSAPI is a trademark of its owner; Slova is not affiliated with it.
