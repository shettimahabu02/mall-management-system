# Mall Management System (MMS) — Test Starter

This is an early, small test build, not the finished production mall system.

## Included
- Login
- Product registration with existing/manual barcode field
- Stock quantities and low-stock indicator
- Basic POS checkout
- Cash, bank transfer and card/POS payment recording
- Automatic stock deduction
- Recent sales and printable receipt
- SQLite database created automatically

## Run locally
Requires Docker:
```bash
docker build -t mms .
docker run --rm -p 10000:10000 -v mmsdata:/app/data mms
```
Open http://localhost:10000

## Initial login
- Username: `admin`
- Password: `ChangeMe123!`

Change the default password before putting real information in the system. This starter does not yet include a password-change screen, advanced roles, automated payment gateway confirmation, refunds, purchase orders, audit trail, cloud/local synchronisation, or hardened production security. Do not use it for real customer transactions or real financial records.

## Deploy to Render using GitHub
1. Create a GitHub repository named `mall-management-system`.
2. Upload all files and folders from this ZIP to the repository root (not the ZIP itself).
3. In Render, choose **New +** → **Web Service**.
4. Connect GitHub if prompted, select `mall-management-system`.
5. Choose **Docker** as the runtime/environment.
6. Create the service. Render will build the Dockerfile.
7. For persistent test data, add a Render persistent disk mounted at `/app/data` if your plan supports it. Without persistent storage, database data may be lost when the service is replaced/redeployed.
8. Open the generated `onrender.com` URL and sign in.

Important: Render's public web deployment is for online testing only. It is not the offline/LAN architecture planned for the mall.
