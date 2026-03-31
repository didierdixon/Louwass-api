<?php

namespace App\Http\Controllers\Api;

use OpenApi\Annotations as OA;

/**
 * @OA\Info(
 *     title="Louwass API",
 *     version="1.0.0",
 *     description="API REST plateforme immobilière Louwass — Dakar"
 * )
 * @OA\Server(url="http://localhost:8000/api/v1", description="Local")
 * @OA\SecurityScheme(
 *     securityScheme="bearerAuth",
 *     type="http",
 *     scheme="bearer"
 * )
 * @OA\PathItem(path="/")
 */
class SwaggerController {}