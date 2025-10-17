<?php
session_start();
require_once '../config/config.php';

// Verificar si el usuario está autenticado
if (!isAuthenticated()) {
    redirect('views/auth/login.php');
    exit();
}
?>

<!-- CSS específico para el nuevo dashboard -->
<link rel="stylesheet" href="<?php echo BASE_URL; ?>assets/css/dashboard-new.css">

<!-- Dashboard Nuevo Diseño -->
<div class="dashboard-new">
    <!-- Tarjetas de Comunicados -->
    <div class="comunicados-header">
        <div class="comunicado-card">
            <div class="comunicado-icon">4</div>
            <div class="comunicado-text">
                <p class="comunicado-title">Nuevos Comunicados</p>
                <p class="comunicado-subtitle">Gerentes</p>
            </div>
        </div>
        
        <div class="comunicado-card">
            <div class="comunicado-icon">2</div>
            <div class="comunicado-text">
                <p class="comunicado-title">Nuevos Comunicados</p>
                <p class="comunicado-subtitle">Jefes de Mostrador</p>
            </div>
        </div>
        
        <div class="comunicado-card">
            <div class="comunicado-icon">7</div>
            <div class="comunicado-text">
                <p class="comunicado-title">Nuevos Comunicados</p>
                <p class="comunicado-subtitle">Ventas</p>
            </div>
        </div>
        
        <div class="comunicado-card">
            <div class="comunicado-icon">5</div>
            <div class="comunicado-text">
                <p class="comunicado-title">Nuevos Comunicados</p>
                <p class="comunicado-subtitle">Organizacionales</p>
            </div>
        </div>
        
        <div class="comunicado-card">
            <div class="comunicado-icon">2</div>
            <div class="comunicado-text">
                <p class="comunicado-title">Nuevos Comunicados</p>
                <p class="comunicado-subtitle">Desarrollo</p>
            </div>
        </div>
        
        <div class="comunicado-card">
            <div class="comunicado-icon">1</div>
            <div class="comunicado-text">
                <p class="comunicado-title">Nuevos Comunicados</p>
                <p class="comunicado-subtitle">Higiene y Salud</p>
            </div>
        </div>
    </div>

    <!-- Layout Principal de Dos Columnas -->
    <div class="dashboard-main-layout">
        <!-- Columna Izquierda -->
        <div class="left-column">
            <!-- Sección de Actualización -->
            <div class="actualizacion-section">
                <div class="actualizacion-header">
                    Actualización
                </div>
                
                <div class="programa-referidos">
                    <h2 class="referidos-title">Programa de referidos.</h2>
                    
                    <p style="margin-bottom: 20px;">Sabemos que tienes una red de conexiones valiosas que puedes recomendar para integrarse a RC, y queremos recompensarlo.</p>
                    
                    <div class="referidos-content">
                        <div class="referidos-bases">
                            <h3>Bases</h3>
                            <div class="base-item">1. Debes contar con al menos 3 meses de antigüedad en la empresa.</div>
                            <div class="base-item">2. El referido debe ser contratado, y cumplir un período de 3 meses con buenos resultados</div>
                            <p style="margin-top: 15px; font-size: 14px;">
                                <i class="bi bi-star-fill" style="color: #f1c40f;"></i>
                                Por cada referido con cumplimiento se otorgarán: <strong>$800.00</strong>
                            </p>
                        </div>
                    </div>
                    
                    <div class="no-limite">
                        No hay límite de referidos
                    </div>
                </div>
                
                <div style="background: #f8f9fa; border-radius: 10px; padding: 15px; margin-top: 20px;">
                    <p style="margin: 0; font-size: 14px; color: #333;">
                        <strong>¡Invita a tus conocidos y familiares a formar parte de esta gran empresa!</strong><br>
                        El programa de referidos se aplica a aquellos colaboradores interesados en los puestos de Gerente, Jefe de Mostrador, Vendedor, Operador, Cajera, Chofer de Motocicleta y Auxiliar de Refacciones.
                    </p>
                </div>
                
                <div style="display: flex; gap: 10px; margin-top: 15px; align-items: center;">
                    <i class="bi bi-telephone" style="color: #e74c3c;"></i>
                    <i class="bi bi-envelope" style="color: #e74c3c;"></i>
                    <span style="font-size: 14px;">En caso de tener un referido, comunícate con Ernesto Urbina al 55 4806 6474 o al número corto 492.</span>
                </div>
            </div>

            <!-- Accesos Rápidos -->
            <div class="accesos-rapidos">
                <h3 class="accesos-title">Accesos Rápidos</h3>
                
                <div class="accesos-grid">
                    <div class="acceso-item boletines">
                        <div class="acceso-icon">
                            <i class="bi bi-file-text"></i>
                        </div>
                        <div class="acceso-text">Boletines Técnicos</div>
                    </div>
                    
                    <div class="acceso-item desarrollo">
                        <div class="acceso-icon">
                            <i class="bi bi-award"></i>
                        </div>
                        <div class="acceso-text">Desarrollo</div>
                    </div>
                    
                    <div class="acceso-item seguridad">
                        <div class="acceso-icon">
                            <i class="bi bi-shield-check"></i>
                        </div>
                        <div class="acceso-text">Seguridad</div>
                    </div>
                    
                    <div class="acceso-item higiene">
                        <div class="acceso-icon">
                            <i class="bi bi-person-plus"></i>
                        </div>
                        <div class="acceso-text">Higiene y Salud</div>
                    </div>
                    
                    <div class="acceso-item formatos">
                        <div class="acceso-icon">
                            <i class="bi bi-file-earmark"></i>
                        </div>
                        <div class="acceso-text">Formatos</div>
                    </div>
                    
                    <div class="acceso-item mercado">
                        <div class="acceso-icon">
                            <i class="bi bi-graph-up"></i>
                        </div>
                        <div class="acceso-text">Mercado Libre</div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Columna Derecha -->
        <div class="right-column">
            <!-- Calendario -->
            <div class="calendario-section">
                <div class="calendario-header">
                    <h3 class="calendario-title">Calendario Laboral</h3>
                    <p class="calendario-fecha">Lunes 24, Julio</p>
                </div>
                
                <div class="calendario-grid">
                    <div class="calendario-dia header">D</div>
                    <div class="calendario-dia header">L</div>
                    <div class="calendario-dia header">M</div>
                    <div class="calendario-dia header">M</div>
                    <div class="calendario-dia header">J</div>
                    <div class="calendario-dia header">V</div>
                    <div class="calendario-dia header">S</div>
                    
                    <div class="calendario-dia normal"></div>
                    <div class="calendario-dia normal">1</div>
                    <div class="calendario-dia normal">2</div>
                    <div class="calendario-dia normal">3</div>
                    <div class="calendario-dia normal">4</div>
                    <div class="calendario-dia normal">5</div>
                    <div class="calendario-dia normal">6</div>
                    
                    <div class="calendario-dia normal">7</div>
                    <div class="calendario-dia normal">8</div>
                    <div class="calendario-dia normal">9</div>
                    <div class="calendario-dia destacado">10</div>
                    <div class="calendario-dia normal">11</div>
                    <div class="calendario-dia normal">12</div>
                    <div class="calendario-dia normal">13</div>
                    
                    <div class="calendario-dia normal">14</div>
                    <div class="calendario-dia destacado">15</div>
                    <div class="calendario-dia normal">16</div>
                    <div class="calendario-dia normal">17</div>
                    <div class="calendario-dia normal">18</div>
                    <div class="calendario-dia normal">19</div>
                    <div class="calendario-dia normal">20</div>
                    
                    <div class="calendario-dia prenomina">21</div>
                    <div class="calendario-dia normal">22</div>
                    <div class="calendario-dia normal">23</div>
                    <div class="calendario-dia normal">24</div>
                    <div class="calendario-dia normal">25</div>
                    <div class="calendario-dia normal">26</div>
                    <div class="calendario-dia normal">27</div>
                    
                    <div class="calendario-dia normal">28</div>
                    <div class="calendario-dia normal">29</div>
                    <div class="calendario-dia normal">30</div>
                    <div class="calendario-dia normal">31</div>
                    <div class="calendario-dia normal"></div>
                    <div class="calendario-dia normal"></div>
                    <div class="calendario-dia normal"></div>
                </div>
                
                <div style="margin-top: 20px; font-size: 12px;">
                    <div style="display: flex; align-items: center; margin-bottom: 5px;">
                        <div style="width: 15px; height: 15px; background: #ff9800; border-radius: 3px; margin-right: 8px;"></div>
                        <span>Día de Prenómina</span>
                    </div>
                    <div style="display: flex; align-items: center;">
                        <div style="width: 15px; height: 15px; background: #ff5722; border-radius: 3px; margin-right: 8px;"></div>
                        <span>Día de Prenómina</span>
                    </div>
                </div>
            </div>

            <!-- Guía de Navegación -->
            <div class="navegacion-section">
                <h3 class="navegacion-title">Guía de Navegación</h3>
                
                <div class="navegacion-content">
                    <div style="text-align: center; margin-bottom: 20px;">
                        <div style="background: linear-gradient(135deg, #2e69f8, #1e4fd6); color: white; padding: 20px; border-radius: 10px; display: inline-block;">
                            <h4 style="margin: 0; font-size: 18px;">GUÍA DE NAVEGACIÓN</h4>
                        </div>
                    </div>
                    
                    <div class="contacto-info">
                        <div class="contacto-item">
                            <i class="bi bi-telephone"></i>
                            <span>55 4806 6474 (Ernesto Urbina)</span>
                        </div>
                        <div class="contacto-item">
                            <i class="bi bi-hash"></i>
                            <span>Número corto: 492</span>
                        </div>
                        <div class="contacto-item">
                            <i class="bi bi-envelope"></i>
                            <span>soporte@intranet.com</span>
                        </div>
                        <div class="contacto-item">
                            <i class="bi bi-globe"></i>
                            <span>Portal Corporativo INTRANET</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Scripts básicos del dashboard -->
<script>
    // Definir BASE_URL para las llamadas AJAX
    window.BASE_URL = '<?php echo BASE_URL; ?>';
    
    // Mensaje de consola para confirmar que el dashboard está cargado
    console.log('📋 Dashboard nuevo diseño cargado correctamente');
    console.log('🎨 Diseño basado en la imagen proporcionada');
</script>