# Batch ke hisaab se expiry aur price

## Usool

- Purana batch pehle bikta hai, apni price aur apni expiry par.
- Woh khatam hote hi agla batch khud active hota hai. Medicine par us ka batch number, expiry, sale price aur purchase price lag jati hai.
- Tarteeb: jo batch bik raha hai, phir sab se pehle expire hone wala, phir jo pehle aaya.

Misal: 5 syrup @ 200 (exp 06/2027) pare hain, 10 naye @ 240 (exp 12/2028) aaye.

| Kaam | Price | Expiry |
|---|---|---|
| Naya order aaya | 200 | 06/2027 |
| 5 purane bik gaye | 240 | 12/2028 |
| Ek hi bill mein 7 becha | 5 × 200 + 2 × 240 = 1,480 | 12/2028 |

## Database

Migration: `2026_12_23_000001_add_prices_to_medicine_batches.php`. Koi purana column ya data nahi badalta.

| Table | Tabdeeli |
|---|---|
| `medicine_batches` | naye columns `purchase_price`, `sale_price`, `pack_purchase_price`, `pack_sale_price`, `purchase_order_item_id` |
| `sale_item_batches` (nayi) | `sale_item_id`, `medicine_batch_id`, `quantity`: kaunsi sale kis batch se hui |

`medicines` aur `sale_items` mein column nahi dala: cloud sync poori row bhejta hai, aur jis server par yeh migration na ho wahan sync ruk jata.
Batch wali dono tables sync nahi hotin (`medicine_batches` pehle bhi nahi hoti thi).

## Code

| File | Kya badla |
|---|---|
| `app/Services/Stock/BatchStock.php` (nayi) | batch ka saara hisaab: `consume`, `receive`, `restore`, `amend`, `settle`, `lots` |
| `PosController.php` | sale purane batch se; profit har batch ki apni purchase price se; purani price wala cart rokta hai |
| `SaleController.php` | refund usi batch mein wapas jata hai jis se bika tha |
| `PurchaseOrderController.php` | naya order medicine ki price nahi badalta, batch mein rakhta hai; edit/delete sirf apne batch par |
| `MedicineController.php` | form se "new batch" ya "correction"; wastage purane batch se; POS ko batches ki list |
| `MedicineReturnController.php` | supplier return purane batch se; replacement naya batch banta hai |
| `DashboardController.php` | stock value mein har batch ki apni price |
| `BackupController.php` | purani `.sqlite` restore karne ke baad migration khud chalti hai |
| `public/assets/js/pos.js` | cart mein do price wali line; bill mein alag alag lines |
| `public/assets/js/script.js` | Medicines list mein agla batch; new batch ka sawal; refund line ke hisaab se |

Tests: `tests/Feature/BatchStockTest.php`
