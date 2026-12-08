<?php

namespace Tests\Unit\Mail;

use App\Mail\ResetPasswordMail;
use Tests\TestCase;

class ResetPasswordMailTest extends TestCase
{
    private string $enlace = 'http://localhost/reset-password/token-de-prueba?email=ana%40test.local';

    public function test_el_asunto_es_recuperacion_de_contrasena(): void
    {
        // Arrange
        $correo = new ResetPasswordMail($this->enlace);

        // Act
        $sobre = $correo->envelope();

        // Assert
        $this->assertSame('Recuperación de Contraseña', $sobre->subject);
    }

    public function test_el_correo_incluye_el_enlace_con_el_token(): void
    {
        // Arrange
        $correo = new ResetPasswordMail($this->enlace);

        // Act
        $html = $correo->render();

        // Assert
        $this->assertStringContainsString($this->enlace, $html);
    }

    public function test_el_correo_avisa_que_el_enlace_expira_en_30_minutos(): void
    {
        // Arrange
        $correo = new ResetPasswordMail($this->enlace);

        // Act
        $html = $correo->render();

        // Assert
        $this->assertStringContainsString('expira en 30 minutos', $html);
    }
}
