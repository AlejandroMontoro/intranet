GUÍA DE MIGRACIÓN - DATOS EXPORTADOS
====================================

Este paquete contiene la información extraída del portal Liferay para el sitio ID: 451292
Fecha de generación: 2026-02-12 23:12:19

ARCHIVOS INCLUIDOS:
1. liferay_migration_data.json
   - Contiene TODA la información estructurada en formato legible por máquina.
   - Estructura:
     * metadata: Información general.
     * file_structure: Árbol recursivo de carpetas y archivos.
       - Cada nodo tiene: id, name, type (folder/file), permissions (roles con acceso explícito).
     * users_audit: Lista de usuarios activos con sus roles y carpetas a las que tienen acceso explícito.

NOTAS IMPORTANTES:
- SOLO se incluyen elementos con status=0 (Aprobados/Publicados).
- SOLO se incluyen carpetas visibles (hidden_=0).
- Los permisos mostrados son aquellos asignados explícitamente en la tabla ResourcePermission.
- Los roles 'RC' han sido incluidos en la auditoría.
