function openModal(type, id = 0) {
    document.getElementById('modal-bg').style.display = 'flex';
    if (type === 'add') {
        document.getElementById('modal-title').innerText = 'Добавить товар';
        document.getElementById('form_type').value = 'add';
        document.getElementById('modal-form').reset();
    } else if (type === 'edit') {
        document.getElementById('modal-title').innerText = 'Редактировать товар';
        document.getElementById('form_type').value = 'edit';
        fetch(`get_product.php?id=${id}`)
        .then(res => res.json())
        .then(data => {
            document.getElementById('product_id').value = data.id;
            document.getElementById('name_product').value = data.name_product;
            document.getElementById('type_product').value = data.type_product;
            document.getElementById('product_des').value = data.product_des;
            document.getElementById('description').value = data.description;
            document.getElementById('global_id').value = data.global_id;
            document.getElementById('sale').value = data.sale;
            document.getElementById('composition').value = data.сomposition;
            document.getElementById('image').value = data.image;
            document.getElementById('min_id').value = data.min_id;
            document.getElementById('sale_r').value = data.sale_r;
        });
    }
}

function closeModal() {
    document.getElementById('modal-bg').style.display = 'none';
}

document.getElementById('modal-bg').addEventListener('click', function(e){
    if(e.target === this) closeModal();
});