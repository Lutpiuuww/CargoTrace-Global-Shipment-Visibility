<?php

namespace Database\Seeders;

use App\Models\Location;
use Illuminate\Database\Seeder;

class GlobalNetworkSeeder extends Seeder
{
    public function run(): void
    {
        // Reference hubs only; never invent shipments or tracking events for existing customers.
        $hubs = [
            ['Port of Belawan','Medan','Indonesia','ID',3.783,98.694,'Asia/Jakarta'],
            ['Port of Batam','Batam','Indonesia','ID',1.116,104.041,'Asia/Jakarta'],
            ['Port of Tanjung Priok','Jakarta','Indonesia','ID',-6.105,106.886,'Asia/Jakarta'],
            ['Port of Tanjung Perak','Surabaya','Indonesia','ID',-7.205,112.735,'Asia/Jakarta'],
            ['Port of Tanjung Emas','Semarang','Indonesia','ID',-6.944,110.427,'Asia/Jakarta'],
            ['Port of Benoa','Denpasar','Indonesia','ID',-8.743,115.213,'Asia/Makassar'],
            ['Port of Makassar','Makassar','Indonesia','ID',-5.129,119.408,'Asia/Makassar'],
            ['Port of Bitung','Bitung','Indonesia','ID',1.445,125.186,'Asia/Makassar'],
            ['Port of Balikpapan','Balikpapan','Indonesia','ID',-1.261,116.804,'Asia/Makassar'],
            ['Port of Pontianak','Pontianak','Indonesia','ID',-0.023,109.336,'Asia/Pontianak'],
            ['Port of Ambon','Ambon','Indonesia','ID',-3.690,128.180,'Asia/Jayapura'],
            ['Port of Sorong','Sorong','Indonesia','ID',-0.875,131.248,'Asia/Jayapura'],
            ['Port of Jayapura','Jayapura','Indonesia','ID',-2.534,140.718,'Asia/Jayapura'],
            ['Soekarno-Hatta International Airport','Tangerang','Indonesia','ID',-6.1256,106.6559,'Asia/Jakarta'],
            ['Sultan Hasanuddin International Airport','Makassar','Indonesia','ID',-5.0616,119.5540,'Asia/Makassar'],
            ['Banda Aceh city logistics hub','Banda Aceh','Indonesia','ID',5.548,95.324,'Asia/Jakarta'],
            ['Medan city logistics hub','Medan','Indonesia','ID',3.595,98.673,'Asia/Jakarta'],
            ['Padang city logistics hub','Padang','Indonesia','ID',-0.947,100.354,'Asia/Jakarta'],
            ['Pekanbaru city logistics hub','Pekanbaru','Indonesia','ID',0.507,101.447,'Asia/Jakarta'],
            ['Palembang city logistics hub','Palembang','Indonesia','ID',-2.977,104.775,'Asia/Jakarta'],
            ['Bandar Lampung city logistics hub','Bandar Lampung','Indonesia','ID',-5.450,105.267,'Asia/Jakarta'],
            ['Jakarta city logistics hub','Jakarta','Indonesia','ID',-6.209,106.846,'Asia/Jakarta'],
            ['Bandung city logistics hub','Bandung','Indonesia','ID',-6.917,107.619,'Asia/Jakarta'],
            ['Semarang city logistics hub','Semarang','Indonesia','ID',-6.967,110.417,'Asia/Jakarta'],
            ['Yogyakarta city logistics hub','Yogyakarta','Indonesia','ID',-7.795,110.369,'Asia/Jakarta'],
            ['Surabaya city logistics hub','Surabaya','Indonesia','ID',-7.258,112.752,'Asia/Jakarta'],
            ['Denpasar city logistics hub','Denpasar','Indonesia','ID',-8.650,115.217,'Asia/Makassar'],
            ['Mataram city logistics hub','Mataram','Indonesia','ID',-8.583,116.116,'Asia/Makassar'],
            ['Kupang city logistics hub','Kupang','Indonesia','ID',-10.178,123.607,'Asia/Makassar'],
            ['Pontianak city logistics hub','Pontianak','Indonesia','ID',-0.027,109.342,'Asia/Pontianak'],
            ['Banjarmasin city logistics hub','Banjarmasin','Indonesia','ID',-3.320,114.590,'Asia/Makassar'],
            ['Balikpapan city logistics hub','Balikpapan','Indonesia','ID',-1.265,116.832,'Asia/Makassar'],
            ['Samarinda city logistics hub','Samarinda','Indonesia','ID',-0.502,117.153,'Asia/Makassar'],
            ['Makassar city logistics hub','Makassar','Indonesia','ID',-5.148,119.432,'Asia/Makassar'],
            ['Palu city logistics hub','Palu','Indonesia','ID',-0.891,119.870,'Asia/Makassar'],
            ['Kendari city logistics hub','Kendari','Indonesia','ID',-3.998,122.513,'Asia/Makassar'],
            ['Manado city logistics hub','Manado','Indonesia','ID',1.474,124.842,'Asia/Makassar'],
            ['Ambon city logistics hub','Ambon','Indonesia','ID',-3.695,128.182,'Asia/Jayapura'],
            ['Ternate city logistics hub','Ternate','Indonesia','ID',0.790,127.384,'Asia/Jayapura'],
            ['Sorong city logistics hub','Sorong','Indonesia','ID',-0.876,131.255,'Asia/Jayapura'],
            ['Jayapura city logistics hub','Jayapura','Indonesia','ID',-2.591,140.669,'Asia/Jayapura'],
            ['Port of New York and New Jersey','New York','United States','US',40.67,-74.15,'America/New_York'],
            ['Port of Vancouver','Vancouver','Canada','CA',49.29,-123.11,'America/Vancouver'],
            ['Port of Santos','Santos','Brazil','BR',-23.96,-46.30,'America/Sao_Paulo'],
            ['Port of Callao','Lima','Peru','PE',-12.05,-77.15,'America/Lima'],
            ['Port of Manzanillo','Manzanillo','Mexico','MX',19.05,-104.31,'America/Mexico_City'],
            ['Port of Buenos Aires','Buenos Aires','Argentina','AR',-34.58,-58.37,'America/Argentina/Buenos_Aires'],
            ['Port of Antwerp-Bruges','Antwerp','Belgium','BE',51.27,4.35,'Europe/Brussels'],
            ['Port of Hamburg','Hamburg','Germany','DE',53.53,9.96,'Europe/Berlin'],
            ['Port of Rotterdam','Rotterdam','Netherlands','NL',51.9475,4.1333,'Europe/Amsterdam'],
            ['Port of Felixstowe','Felixstowe','United Kingdom','GB',51.95,1.31,'Europe/London'],
            ['Port of Algeciras','Algeciras','Spain','ES',36.13,-5.43,'Europe/Madrid'],
            ['Port of Piraeus','Athens','Greece','GR',37.94,23.64,'Europe/Athens'],
            ['Port of Durban','Durban','South Africa','ZA',-29.88,31.04,'Africa/Johannesburg'],
            ['Port of Mombasa','Mombasa','Kenya','KE',-4.06,39.66,'Africa/Nairobi'],
            ['Tanger Med Port','Tangier','Morocco','MA',35.89,-5.50,'Africa/Casablanca'],
            ['Port of Tema','Tema','Ghana','GH',5.63,0.01,'Africa/Accra'],
            ['Port of Lagos','Lagos','Nigeria','NG',6.44,3.38,'Africa/Lagos'],
            ['Jebel Ali Port','Dubai','United Arab Emirates','AE',24.99,55.06,'Asia/Dubai'],
            ['Port of Salalah','Salalah','Oman','OM',16.94,54.00,'Asia/Muscat'],
            ['King Abdulaziz Port','Dammam','Saudi Arabia','SA',26.48,50.20,'Asia/Riyadh'],
            ['Port of Colombo','Colombo','Sri Lanka','LK',6.96,79.85,'Asia/Colombo'],
            ['Jawaharlal Nehru Port','Mumbai','India','IN',18.95,72.95,'Asia/Kolkata'],
            ['Port of Busan','Busan','South Korea','KR',35.10,129.04,'Asia/Seoul'],
            ['Port of Singapore','Singapore','Singapore','SG',1.2644,103.8222,'Asia/Singapore'],
            ['Kuala Lumpur logistics hub','Kuala Lumpur','Malaysia','MY',3.143,101.696,'Asia/Kuala_Lumpur'],
            ['Singapore logistics hub','Singapore','Singapore','SG',1.352,103.820,'Asia/Singapore'],
            ['Port of Yokohama','Yokohama','Japan','JP',35.45,139.65,'Asia/Tokyo'],
            ['Port of Melbourne','Melbourne','Australia','AU',-37.84,144.91,'Australia/Melbourne'],
            ['Port of Auckland','Auckland','New Zealand','NZ',-36.84,174.78,'Pacific/Auckland'],
            ['Sydney Airport','Sydney','Australia','AU',-33.94,151.18,'Australia/Sydney'],
            ['Hamad International Airport','Doha','Qatar','QA',25.27,51.61,'Asia/Qatar'],
            ['Heathrow Airport','London','United Kingdom','GB',51.47,-0.45,'Europe/London'],
            ['John F. Kennedy International Airport','New York','United States','US',40.64,-73.78,'America/New_York'],
            ['O. R. Tambo International Airport','Johannesburg','South Africa','ZA',-26.14,28.25,'Africa/Johannesburg'],
            ['Incheon International Airport','Seoul','South Korea','KR',37.46,126.44,'Asia/Seoul'],
            ['São Paulo Guarulhos Airport','São Paulo','Brazil','BR',-23.43,-46.47,'America/Sao_Paulo'],
        ];
        foreach ($hubs as [$name,$city,$country,$code,$lat,$lon,$timezone]) {
            Location::firstOrCreate(['name'=>$name,'country_code'=>$code], [
                'city'=>$city,'country'=>$country,'latitude'=>$lat,'longitude'=>$lon,
                'timezone'=>$timezone,'is_active'=>true,
            ]);
        }
    }
}
