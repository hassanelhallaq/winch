DriverDiscoveryContract 
نحن نحتاجه لان لديك Domain اسمه Driver
وفيه منطق  وخورزميات ل 

* nearest driver algorithm
* geo queries
* redis geo
   
الـ domain لا يعتمد على آخر إلا عبر الـ Contract
=========================================
DriverStatus

يتم من خلالها تعريف حالات السائق

==================================
DriverDomainServiceProvider 

The current implementation uses relational database proximity queries,
but the architecture intentionally allows replacing the discovery strategy
with Redis GEOSEARCH, PostGIS, or external dispatching engines without
affecting upstream consumers.

=================================


DriverDiscoveryService

هذا الكود عبارة عن خدمة مسؤولة عن إيجاد أقرب السائقين المتاحين بناءً على موقع نقطة الالتقاط (latitude/longitude).


==================================


composer install
cp .env.example .env && php artisan key:generate
 php artisan migrate --seed
npm install && npm run build
php artisan serve
