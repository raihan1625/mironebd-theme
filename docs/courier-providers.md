# Courier Check — provider roadmap

Current state (v1.7.1): **Steadfast only**, via their official API
(`portal.packzy.com/api/v1`). The module calls the classic
`/fraud_check/{phone}` endpoint first, then falls back to
`/fraud_check/score/{phone}` when the classic response is empty or uses an
unrecognized field layout. Merchant api_key/secret_key come from
Customize > Courier Check — nothing is hardcoded.

Diagnosing "no data": `WooCommerce > Courier Check`, tick **show raw API
response**, run the number. The panel shows each endpoint hit — HTTP code,
whether our parser recognized the payload, and the truncated raw body:

- `HTTP 401/403` → wrong/expired keys, or the account lacks API access.
- `HTTP 200 + parsed` → real data came back (delivered/cancelled counts or
  a delivery ratio).
- `HTTP 200 + not parsed` → Steadfast answered but shaped differently —
  capture the body and extend the field scan in
  `custom_theme_courier_steadfast_parse()`.
- `HTTP 0` → transport failure (timeout/DNS), not an API answer.

"No record" means the API answered successfully with zero history — the
customer simply has no Steadfast parcels yet. That is NOT a block signal.

## Why Pathao / RedX / Paperfly are not built in

None of them publish an official fraud-check / delivery-ratio API:

- **Pathao** — merchant API covers order creation and tracking only.
- **RedX** — same: shipment APIs, no recipient-history endpoint.
- **Paperfly** — no public API at all for this.

The BD "courier check" tools that show combined Steadfast+Pathao+RedX
stats get the data one of two ways:

1. **Paid aggregator SaaS** — a third party aggregates records and sells
   API access. Legitimate path: if you subscribe to one, a provider plugs
   straight into `custom_theme_courier_providers` (see stub below).
2. **Unofficial portal-login scraping** — the tool logs into the courier's
   merchant dashboard with YOUR credentials and calls their internal web
   endpoints. NOT recommended: violates courier ToS, stores dashboard
   passwords as plaintext-ish secrets, and breaks silently on every UI
   change. We do not build this.

## Adding a provider

`custom_theme_courier_providers()` returns `slug => callable( $phone )`.
Each callable gets a normalized `01XXXXXXXXX` and returns
`array( 'delivered' => int|-1, 'cancelled' => int|-1, 'total' => int,
'ratio' => int|null )` or `false` when its API did not answer.
`-1` = unknown count (ratio-only source), `ratio` = delivery success %.

```php
add_filter( 'custom_theme_courier_providers', function ( $providers ) {
    if ( get_theme_mod( 'myagg_key', '' ) !== '' ) {
        $providers['myagg'] = 'myagg_check';
    }
    return $providers;
} );

function myagg_check( $phone ) {
    $resp = wp_remote_get( 'https://example-api.test/check/' . rawurlencode( $phone ), array(
        'timeout' => 8,
        'headers' => array( 'Authorization' => 'Bearer ' . get_theme_mod( 'myagg_key', '' ) ),
    ) );
    if ( is_wp_error( $resp ) || 200 !== wp_remote_retrieve_response_code( $resp ) ) {
        return false;
    }
    $d = json_decode( wp_remote_retrieve_body( $resp ), true );
    // map $d fields into the result array shape above
}
```

Provider selection today is first-answer-wins. If a second provider is
added, decide whether the UI should aggregate (query all, show per-courier
rows) — that is a small change in `custom_theme_courier_check_phone()` and
the badge renderer.
