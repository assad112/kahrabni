  if(document.getElementById('change-logo-image')){
  document.getElementById('change-logo-image').addEventListener('click', function() {
    document.getElementById('logoInput').click();
  });
  
  document.getElementById('logoInput').addEventListener('change', function() {
    handleFileUpload('logoInput', 'logo-camera-icon', 'logo-photo', 'logoValue');
  });
  }
  
  
  function handleFileUpload(inputId, cameraIconId, imageId, valueId) {
    var input = document.getElementById(inputId);
    var id = input.getAttribute('data-id');
    var table = input.getAttribute('data-table');
    var type = input.getAttribute('data-type');
    var phototype = input.getAttribute('data-photo-type');
    var path = input.getAttribute('data-path');
    var url = input.getAttribute('data-url');
    var csrfToken = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
    var file = input.files[0];
  
    var formData = new FormData();
    formData.append('file', file);
    formData.append('table', table);
    formData.append('type', type);
    formData.append('phototype', phototype);
    formData.append('path', path);
    formData.append('id', id);
    formData.append('_token', csrfToken);
  
    var cameraIcon = document.getElementById(cameraIconId);
  
    cameraIcon.classList.remove('fa-camera');
    cameraIcon.classList.add('fa-spinner', 'fa-spin'); // Change icon to fa-spinner
  
    var loader = document.createElement('div');
    loader.className = 'loader';
    cameraIcon.parentNode.appendChild(loader); // Add loader element
  
    fetch(url, {
      method: 'POST',
      body: formData
    })
      .then(response => response.json())
      .then(data => {
        var imageElement = document.getElementById(imageId);
        imageElement.src = data.fullPath;
        cameraIcon.classList.remove('fa-spinner', 'fa-spin');
        cameraIcon.classList.add('fa-camera'); // Revert back to fa-camera icon
        document.getElementById(valueId).value = data.file; // Set the value of the hidden input
        cameraIcon.parentNode.removeChild(loader); // Remove the loader element
      })
      .catch(error => {
        console.error('Something went wrong: ', error);
        cameraIcon.classList.remove('fa-spinner', 'fa-spin');
        cameraIcon.classList.add('fa-camera'); // Revert back to fa-camera icon
        cameraIcon.parentNode.removeChild(loader); // Remove the loader element
      });
  }
  // End of Upload Profile Cover And photo 