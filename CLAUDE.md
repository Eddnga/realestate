# RentDesk (realestate)

Laravel 13 SaaS for Kenyan landlords, caretakers and tenants: rent by M-Pesa (Daraja), water readings,
garbage fees, maintenance, SMS/WhatsApp. Spec and roadmap: see README.

## Rules
- Every business table has `account_id`; its model uses `App\Models\Concerns\BelongsToAccount`.
- No signed-in user (jobs, M-Pesa callbacks, public QR pay pages): wrap work in
  `app(CurrentAccount::class)->runAs($account, fn () => ...)`.
- Money is integer KES cents (`App\Support\Money`). Phones are `2547XXXXXXXX` (`App\Support\Phone`).
- Roles live in `account_user` (landlord, caretaker, tenant), checked with `->middleware('role:...')`.
- Avoid implicit route model binding for scoped models; look records up inside the controller.
- Never commit `.env` or real Daraja keys. Never change `APP_KEY` in production (credentials are encrypted with it).
- Run `php artisan test` before pushing.
