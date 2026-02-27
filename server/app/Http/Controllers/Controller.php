<?php

namespace App\Http\Controllers;

use OpenApi\Attributes as OA;

#[OA\Info(title: 'PIM Commerce API', version: '1.0.0', description: 'Product Information Management API')]
#[OA\Server(url: 'http://localhost:3001/api', description: 'Local development')]
#[OA\Tag(name: 'Products', description: 'Product management')]
#[OA\Tag(name: 'Brands', description: 'Brand catalog')]
#[OA\Tag(name: 'Categories', description: 'Category catalog')]
#[OA\Tag(name: 'Suppliers', description: 'Supplier catalog')]
#[OA\Tag(name: 'Attributes', description: 'Attribute definitions')]
#[OA\Tag(name: 'Import', description: 'CSV and supplier import')]
abstract class Controller
{
    //
}
