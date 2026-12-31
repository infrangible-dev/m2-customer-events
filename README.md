# Infrangible Customer Events

Dispatches exactly one event per request when a customer was created, changed or deleted. For developers who send
customers to other systems, for example a CRM or ERP.

Magento saves a customer several times in many requests, and each address on its own. Whoever listens to these saves
sends the same customer again and again, often with incomplete data. This module collects the saves and dispatches one
event at the end of the request, with the customer as it is stored then.

## Events

| Event                          | When                                                            |
|--------------------------------|-----------------------------------------------------------------|
| `infrangible_customer_created` | A new customer was saved                                        |
| `infrangible_customer_updated` | A customer was saved, or an address was saved or deleted        |
| `infrangible_customer_deleted` | A customer was deleted                                          |

All events have the same data:

- `customer_id`: the ID as integer
- `customer`: the customer as `Magento\Customer\Api\Data\CustomerInterface`, with all addresses. For a deleted
  customer, it is the state before the deletion.

Example of an observer in `etc/events.xml`:

```xml
<event name="infrangible_customer_updated">
    <observer name="my_module_send_customer" instance="My\Module\Observer\SendCustomer"/>
</event>
```

## Good to know

- **Only stored changes:** changes that were rolled back dispatch no event.
- **A new customer** who is changed in the same request only dispatches the created event. A deleted customer only
  dispatches the deleted event.
- **Pages, the admin, REST and GraphQL** collect the events until the end of the request.
- **Cron jobs and console commands** have no such end, so they dispatch an event with every save. The customer can still
  be without addresses then; each address dispatches an updated event of its own.
- **Saving without a change** also dispatches an event, as Magento does not tell the difference.
- **Errors** of an observer are written to the log and do not stop the request, because the customer is already saved.
- **Observers may save the customer.** This dispatches no further event, so there are no endless loops.
- Observers run before the response is sent. Slow connections should put the customer into a queue.

## Requirements

- Magento Open Source or Adobe Commerce 2.4.6 or newer
- PHP 8.1 or newer

## Installation

```bash
composer require infrangible/m2-customer-events
bin/magento module:enable Infrangible_CustomerEvents
bin/magento setup:upgrade
```

In production mode, also run `bin/magento setup:di:compile`.

## License

Infrangible Customer Events is licensed under the MIT License - see the LICENSE file for details.
