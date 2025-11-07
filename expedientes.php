<tbody>
    <?php if (empty($expedientes)): ?>
    <tr>
        <td colspan="<?php echo $es_super_admin ? '6' : '5'; ?>" class="text-center">No hay expedientes registrados.</td>
    </tr>
    <?php else: ?>
        <?php foreach ($expedientes as $exp): ?>
        
        <tr id="expediente-<?php echo $exp['id_incidente']; ?>">
            <td><?php echo $exp['id_incidente']; ?></td>
            <td><?php echo htmlspecialchars($exp['nombre_victima']); ?></td>
            <td>
                <a href="editar_expediente.php?id=<?php echo $exp['id_incidente']; ?>" class="btn btn-sm btn-warning" title="Editar">
                    <i class="fas fa-pencil-alt"></i>
                </a>
                
                <button type="button" 
                   class="btn btn-sm btn-danger btn-eliminar" 
                   title="Eliminar"
                   data-id="<?php echo $exp['id_incidente']; ?>">
                    <i class="fas fa-trash"></i>
                </button>
                </td>
        </tr>
        <?php endforeach; ?>
    <?php endif; ?>
</tbody>