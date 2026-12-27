<?php
// app/Models/Usuario.php
namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Laravel\Sanctum\HasApiTokens;

class Usuario extends Authenticatable
{
    use HasApiTokens;

    protected $table = 'usuarios';

    protected $fillable = [
        'nombres', 'apellidos', 'fecha_nacimiento', 'tipo_documento',
        'numero_documento', 'correo', 'celular', 'ciudad_residencia',
        'direccion_residencia', 'password',
    ];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'activo' => 'boolean',
            'fecha_nacimiento' => 'date:Y-m-d',
            'email_verificado_en' => 'datetime',
        ];
    }

    public function roles()
    {
        return $this->belongsToMany(Rol::class, 'usuarios_roles', 'usuario_id', 'rol_id');
    }

    public function perfilConductor()
    {
        return $this->hasOne(PerfilConductor::class, 'usuario_id');
    }

    public function vehiculos()
{
    return $this->hasMany(Vehiculo::class, 'usuario_id');
}

public function dispositivosFcm()
{
    return $this->hasMany(DispositivoFcm::class, 'usuario_id');
}

public function ubicacionConductor()
{
    return $this->hasOne(UbicacionConductor::class, 'usuario_id');
}

public function documentosConductor()
{
    return $this->hasMany(
        DocumentoConductor::class,
        'usuario_id'
    );
}


}
