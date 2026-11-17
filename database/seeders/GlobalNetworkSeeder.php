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
            ['Port of New York and New Jersey','New York','United States','US',40.67,-74.15,'America/New_York'],
            ['Port of Vancouver','Vancouver','Canada','CA',49.29,-123.11,'America/Vancouver'],
            ['Port of Santos','Santos','Brazil','BR',-23.96,-46.30,'America/Sao_Paulo'],
            ['Port of Callao','Lima','Peru','PE',-12.05,-77.15,'America/Lima'],
            ['Port of Manzanillo','Manzanillo','Mexico','MX',19.05,-104.31,'America/Mexico_City'],
            ['Port of Buenos Aires','Buenos Aires','Argentina','AR',-34.58,-58.37,'America/Argentina/Buenos_Aires'],
            ['Port of Antwerp-Bruges','Antwerp','Belgium','BE',51.27,4.35,'Europe/Brussels'],
            ['Port of Hamburg','Hamburg','Germany','DE',53.53,9.96,'Europe/Berlin'],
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
