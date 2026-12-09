<?php

use App\Models\Consulta;
use App\Models\Mascota;
use App\Models\Servicio;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Role;

uses(RefreshDatabase::class);

beforeEach(function () {
    foreach (['admin', 'veterinario', 'cliente'] as $rol) {
        Role::firstOrCreate(['name' => $rol, 'guard_name' => 'web']);
    }
});

function crearUsuarioConRol(string $rol, array $overrides = []): User
{
    $user = User::factory()->create(array_merge([
        'password' => Hash::make('password123'),
    ], $overrides));
    $user->assignRole($rol);

    return $user;
}

test('1. registra un nuevo usuario cliente y devuelve 201 con token', function () {
    $res = $this->postJson('/api/v1/auth/register', [
        'name' => 'Cliente Test',
        'email' => 'nuevo@clinica.bo',
        'password' => 'password123',
        'password_confirmation' => 'password123',
    ]);

    $res->assertStatus(201)->assertJsonStructure(['message', 'user', 'token']);
});

test('2. falla registro con datos invalidos devolviendo 422', function () {
    $res = $this->postJson('/api/v1/auth/register', [
        'name' => '',
        'email' => 'no-es-correo',
        'password' => '123',
    ]);

    $res->assertStatus(422)->assertJsonStructure(['message', 'errors']);
});

test('3. inicia sesion correctamente con credenciales validas', function () {
    crearUsuarioConRol('cliente', ['email' => 'login@clinica.bo']);

    $res = $this->postJson('/api/v1/auth/login', [
        'email' => 'login@clinica.bo',
        'password' => 'password123',
    ]);

    $res->assertStatus(200)->assertJsonStructure(['token', 'user']);
});

test('4. rechaza login con credenciales incorrectas devolviendo 401', function () {
    crearUsuarioConRol('cliente', ['email' => 'login401@clinica.bo']);

    $res = $this->postJson('/api/v1/auth/login', [
        'email' => 'login401@clinica.bo',
        'password' => 'clave_mala',
    ]);

    $res->assertStatus(401);
});

test('5. aplica rate limit de 5 intentos por minuto en login devolviendo 429', function () {
    for ($i = 1; $i <= 5; $i++) {
        $this->postJson('/api/v1/auth/login', [
            'email' => 'limite@clinica.bo',
            'password' => 'password123',
        ]);
    }

    $res = $this->postJson('/api/v1/auth/login', [
        'email' => 'limite@clinica.bo',
        'password' => 'password123',
    ]);

    $res->assertStatus(429);
});

test('6. consulta perfil autenticado en /me y cierra sesion en /logout', function () {
    $user = crearUsuarioConRol('cliente');
    $token = $user->createToken('test')->plainTextToken;

    $this->withHeader('Authorization', "Bearer {$token}")
        ->getJson('/api/v1/auth/me')
        ->assertStatus(200)
        ->assertJsonPath('user.email', $user->email);

    $this->withHeader('Authorization', "Bearer {$token}")
        ->postJson('/api/v1/auth/logout')
        ->assertStatus(200);
});

test('7. bloquea acceso sin token a rutas protegidas devolviendo 401', function () {
    $this->getJson('/api/v1/mascotas')->assertStatus(401);
});

test('8. cliente solo ve sus propias mascotas en index', function () {
    $clienteA = crearUsuarioConRol('cliente');
    $clienteB = crearUsuarioConRol('cliente');

    Mascota::factory()->count(2)->create(['user_id' => $clienteA->id]);
    Mascota::factory()->count(3)->create(['user_id' => $clienteB->id]);

    $res = $this->actingAs($clienteA, 'sanctum')->getJson('/api/v1/mascotas');
    $res->assertStatus(200)->assertJsonCount(2, 'data');
});

test('9. cliente recibe 403 al intentar ver mascota de otro cliente', function () {
    $clienteA = crearUsuarioConRol('cliente');
    $clienteB = crearUsuarioConRol('cliente');
    $mascotaAjena = Mascota::factory()->create(['user_id' => $clienteB->id]);

    $this->actingAs($clienteA, 'sanctum')
        ->getJson("/api/v1/mascotas/{$mascotaAjena->id}")
        ->assertStatus(403);
});

test('10. crea una mascota valida devolviendo 201', function () {
    $cliente = crearUsuarioConRol('cliente');

    $res = $this->actingAs($cliente, 'sanctum')->postJson('/api/v1/mascotas', [
        'nombre' => 'Firulais',
        'especie' => 'perro',
        'raza' => 'Mestizo',
        'edad_meses' => 18,
        'peso_kg' => 12.5,
    ]);

    $res->assertStatus(201)->assertJsonPath('data.nombre', 'Firulais');
});

test('11. actualiza y elimina con soft delete una mascota propia', function () {
    $cliente = crearUsuarioConRol('cliente');
    $mascota = Mascota::factory()->create(['user_id' => $cliente->id, 'nombre' => 'Max']);

    $this->actingAs($cliente, 'sanctum')
        ->putJson("/api/v1/mascotas/{$mascota->id}", ['nombre' => 'Max Actualizado'])
        ->assertStatus(200)
        ->assertJsonPath('data.nombre', 'Max Actualizado');

    $this->actingAs($cliente, 'sanctum')
        ->deleteJson("/api/v1/mascotas/{$mascota->id}")
        ->assertStatus(204);

    $this->assertSoftDeleted('mascotas', ['id' => $mascota->id]);
});

test('12. devuelve 404 al consultar una mascota inexistente', function () {
    $admin = crearUsuarioConRol('admin');

    $this->actingAs($admin, 'sanctum')
        ->getJson('/api/v1/mascotas/999999')
        ->assertStatus(404);
});

test('13. soporta busqueda ?q, filtro por especie y ordenamiento en mascotas', function () {
    $admin = crearUsuarioConRol('admin');
    Mascota::factory()->create(['user_id' => $admin->id, 'nombre' => 'Michi Negro', 'especie' => 'gato']);
    Mascota::factory()->create(['user_id' => $admin->id, 'nombre' => 'Rocky', 'especie' => 'perro']);

    $res = $this->actingAs($admin, 'sanctum')
        ->getJson('/api/v1/mascotas?especie=gato&q=Michi&sort=-fecha');

    $res->assertStatus(200)->assertJsonCount(1, 'data');
});

test('14. sube una imagen validada para mascota y devuelve su URL', function () {
    Storage::fake('public');
    $cliente = crearUsuarioConRol('cliente');
    $mascota = Mascota::factory()->create(['user_id' => $cliente->id]);
    $archivo = UploadedFile::fake()->image('mascota.jpg', 400, 400);

    $res = $this->actingAs($cliente, 'sanctum')
        ->postJson("/api/v1/mascotas/{$mascota->id}/foto", ['foto' => $archivo]);

    $res->assertStatus(200)->assertJsonStructure(['message', 'foto_url']);
    expect($res->json('foto_url'))->toContain('/storage/mascotas/');
});

test('15. rechaza archivo no imagen en subida de foto con 422', function () {
    $cliente = crearUsuarioConRol('cliente');
    $mascota = Mascota::factory()->create(['user_id' => $cliente->id]);
    $archivo = UploadedFile::fake()->create('documento.pdf', 100, 'application/pdf');

    $this->actingAs($cliente, 'sanctum')
        ->postJson("/api/v1/mascotas/{$mascota->id}/foto", ['foto' => $archivo])
        ->assertStatus(422);
});

test('16. crea una consulta anidada con servicios en pivote y calcula costo_total en transaccion', function () {
    $vet = crearUsuarioConRol('veterinario');
    $cliente = crearUsuarioConRol('cliente');
    $mascota = Mascota::factory()->create(['user_id' => $cliente->id]);

    $s1 = Servicio::create(['nombre' => 'Consulta General', 'precio_base' => 60, 'duracion_minutos' => 30]);
    $s2 = Servicio::create(['nombre' => 'Baño Medicado', 'precio_base' => 80, 'duracion_minutos' => 60]);

    $res = $this->actingAs($vet, 'sanctum')
        ->postJson("/api/v1/mascotas/{$mascota->id}/consultas", [
            'fecha_consulta' => now()->toDateString(),
            'motivo' => 'Control general',
            'diagnostico' => 'Sano',
            'servicios' => [
                ['servicio_id' => $s1->id, 'cantidad' => 1, 'precio_aplicado' => 60, 'observaciones' => 'Ok'],
                ['servicio_id' => $s2->id, 'cantidad' => 2, 'precio_aplicado' => 80, 'observaciones' => 'Doble sesión'],
            ],
        ]);

    $res->assertStatus(201)->assertJsonPath('data.costo_total', '220.00');
    $this->assertDatabaseHas('consulta_servicio', [
        'servicio_id' => $s2->id,
        'cantidad' => 2,
    ]);
});

test('17. lista consultas anidadas de una mascota', function () {
    $cliente = crearUsuarioConRol('cliente');
    $mascota = Mascota::factory()->create(['user_id' => $cliente->id]);
    Consulta::create([
        'mascota_id' => $mascota->id,
        'fecha_consulta' => now()->toDateString(),
        'motivo' => 'Vacunación',
        'costo_total' => 50,
    ]);

    $this->actingAs($cliente, 'sanctum')
        ->getJson("/api/v1/mascotas/{$mascota->id}/consultas")
        ->assertStatus(200)
        ->assertJsonCount(1, 'data');
});

test('18. gestiona servicios CRUD correctamente', function () {
    $admin = crearUsuarioConRol('admin');

    $create = $this->actingAs($admin, 'sanctum')->postJson('/api/v1/servicios', [
        'nombre' => 'Desparasitación',
        'precio_base' => 45,
        'duracion_minutos' => 20,
    ]);
    $create->assertStatus(201);
    $id = $create->json('data.id');

    $this->actingAs($admin, 'sanctum')->getJson("/api/v1/servicios/{$id}")->assertStatus(200);
    $this->actingAs($admin, 'sanctum')->deleteJson("/api/v1/servicios/{$id}")->assertStatus(204);
});

test('19. gestiona vacunas CRUD correctamente', function () {
    $vet = crearUsuarioConRol('veterinario');
    $cliente = crearUsuarioConRol('cliente');
    $mascota = Mascota::factory()->create(['user_id' => $cliente->id]);

    $res = $this->actingAs($vet, 'sanctum')->postJson('/api/v1/vacunas', [
        'mascota_id' => $mascota->id,
        'nombre_vacuna' => 'Antirrábica',
        'lote' => 'L-99',
        'fecha_aplicacion' => now()->toDateString(),
    ]);

    $res->assertStatus(201);
    $vacunaId = $res->json('data.id');

    $this->actingAs($cliente, 'sanctum')
        ->getJson("/api/v1/vacunas/{$vacunaId}")
        ->assertStatus(200);
});

test('20. bloquea acceso de cliente a insumos con 403 y permite a veterinario', function () {
    $cliente = crearUsuarioConRol('cliente');
    $vet = crearUsuarioConRol('veterinario');

    $this->actingAs($cliente, 'sanctum')->getJson('/api/v1/insumos')->assertStatus(403);

    $created = $this->actingAs($vet, 'sanctum')->postJson('/api/v1/insumos', [
        'nombre' => 'Amoxicilina 500mg',
        'categoria' => 'medicamento',
        'stock' => 25,
        'precio_unitario' => 30,
    ]);
    $created->assertStatus(201);
});

test('21. restringe /estadisticas solo a rol admin (403 a no admin, 200 a admin)', function () {
    $cliente = crearUsuarioConRol('cliente');
    $admin = crearUsuarioConRol('admin');

    $this->actingAs($cliente, 'sanctum')->getJson('/api/v1/estadisticas')->assertStatus(403);

    $this->actingAs($admin, 'sanctum')
        ->getJson('/api/v1/estadisticas')
        ->assertStatus(200)
        ->assertJsonStructure([
            'data' => [
                'total_usuarios',
                'total_mascotas',
                'mascotas_por_especie',
                'total_consultas',
                'ingresos_consultas',
                'insumos_bajo_stock',
            ],
        ]);
});

test('22. seeder genera al menos 50 mascotas en la entidad principal', function () {
    $this->seed(\Database\Seeders\DatabaseSeeder::class);

    expect(Mascota::count())->toBeGreaterThanOrEqual(50);
});