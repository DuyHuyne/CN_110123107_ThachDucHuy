# QR bundle source

QR source is included for maintenance. PHP users do not need Node to run this app.
The shipped bundle was built with qrcode 1.5.4 and esbuild, browser platform.
To rebuild in a temporary build directory, install qrcode@1.5.4 and esbuild, copy qr-entry.js there, then run:

```sh
npx esbuild qr-entry.js --bundle --minify --platform=browser --outfile=qr.bundle.js
```

Replace public/qr.bundle.js with that output. Keep THIRD_PARTY_LICENSES.txt with distributions.
