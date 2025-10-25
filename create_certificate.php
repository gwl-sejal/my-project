<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Vehicle PUCC Certificate</title>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
   <link rel="stylesheet" href="style.css">
</head>
<body>
  <div class="view-container">
    <div class="view-header">
      <h1>Vehicle PUCC Certificate</h1>
      <p>Enter vehicle details to generate certificate</p>
      <button class="reset-btn" id="resetBtn">
        <i class="fas fa-redo"></i>
      </button>
    </div>
    
    <div class="form-container">
     <form id="vehicleForm" action="generate_certificate.php" method="POST" enctype="multipart/form-data">

        <div class="form-row">
             <div class="form-group">
            <label for="vehicleNo">Owner Name </label>
            <input type="text" id="ownername" name="owner_name" required>
          </div>
          
          <div class="form-group">
            <label for="vehicleNo">Vehicle No *</label>
            <input type="text" id="vehicleNo" name="vehicle_number" required>
          </div>
          
          <div class="form-group">
            <label for="engineNo">Engine No *</label>
            <input type="text" id="engineNo" name="engineNo" required>
          </div>
        </div>
        
        <div class="form-row">
          <div class="form-group">
            <label for="chassiNo">Chassi No *</label>
            <input type="text" id="chassiNo" name="chassiNo" required>
          </div>
          
          <div class="form-group">
            <label for="vehicleClass">Vehicle Class *</label>
            <div class="custom-select">
              <div class="select-selected" id="vehicleClassSelect">Select Vehicle Class</div>
              <div class="select-items select-hide" id="vehicleClassOptions">
                <div>A/R</div>
                <div>LGV</div>
                <div>HGV</div>
                <div>LMV</div>
                <div>MC</div>
                <div>BUS</div>
                <div>Taxi</div>
                <div>Auto</div>
                <div>Tractor</div>
              </div>
            </div>
            <input type="hidden" id="vehicleClass" name="vehicleClass" required>
          </div>
        </div>
        
        <div class="form-row">
          <div class="form-group">
            <label for="registrationDate">Vehicle Registration Date *</label>
            <input type="date" id="registrationDate" name="registrationDate" required>
          </div>
          
          <div class="form-group">
            <label for="vehicleMake">Vehicle Make</label>
            <input type="text" id="vehicleMake" name="vehicleMake">
          </div>
        </div>
        
        <div class="form-row">
          <div class="form-group">
            <label for="vehicleModel">Vehicle Model</label>
            <input type="text" id="vehicleModel" name="vehicleModel">
          </div>
          
          <div class="form-group">
            <label for="fuelType">Fuel Type</label>
            <div class="custom-select">
              <div class="select-selected" id="fuelTypeSelect">Select Fuel Type</div>
              <div class="select-items select-hide" id="fuelTypeOptions">
                <div>Diesel</div>
                <div>PETROL</div>
                <div>PETROL+CNG</div>
                <div>PETROL+LPG</div>
              </div>
            </div>
            <input type="hidden" id="fuelType" name="fuelType">
          </div>
        </div>
        
        <div class="form-row">
          <div class="form-group">
            <label for="vehicleNorms">Vehicle Norms</label>
            <div class="custom-select">
              <div class="select-selected" id="vehicleNormsSelect">Select Vehicle Norms</div>
              <div class="select-items select-hide" id="vehicleNormsOptions">
                <div>BS II</div>
                <div>BS III</div>
                <div>BS IV</div>
                <div>BS VI</div>
              </div>
            </div>
            <input type="hidden" id="vehicleNorms" name="vehicleNorms">
          </div>
          
          <div class="form-group">
            <label for="testFees">Test Fees</label>
            <div class="custom-select">
              <div class="select-selected" id="testFeesSelect">Select Test Fees</div>
              <div class="select-items select-hide" id="testFeesOptions">
                <div>50</div>
                <div>100</div>
                <div>200</div>
                <div>250</div>
                <div>300</div>
                <div>500</div>
              </div>
            </div>
            <input type="hidden" id="testFees" name="testFees">
          </div>
        </div>
        
        <div class="form-row">
          <div class="form-group">
            <label for="installationDate">Installation Date</label>
            <input type="date" id="installationDate" name="installationDate">
          </div>
          
          <div class="form-group">
            <label for="validity">Validity</label>
            <div class="custom-select">
              <div class="select-selected" id="validitySelect">Select Validity</div>
              <div class="select-items select-hide" id="validityOptions">
                <div>3 month</div>
                <div>6 month</div>
                <div>12 month</div>
              </div>
            </div>
            <input type="hidden" id="validity" name="validity">
          </div>
        </div>
        
        <div class="form-group full-width">
          <label>Photo</label>
          <div class="photo-container" id="photoContainer">
            <div class="photo-icon">
              <i class="fas fa-camera"></i>
            </div>
            <div class="photo-text">Click to upload vehicle photo</div>
            <div class="photo-preview" id="photoPreview"></div>
            <div class="file-name" id="fileName"></div>
            <input type="file" id="photo" name="photo" accept="image/*" style="display: none;">
          </div>
        </div>
        
        <button type="submit" class="submit-btn">
          <i class="fas fa-file-certificate"></i>
          Generate Certificate
        </button>
      </form>
      
      <div class="success-message" id="successMessage">
        <i class="fas fa-check-circle"></i> Form submitted successfully!
      </div>
    </div>
  </div>

  <script>
    // Custom dropdown functionality
    document.addEventListener('DOMContentLoaded', function() {
      // Initialize all custom dropdowns
      initCustomDropdown('vehicleClassSelect', 'vehicleClassOptions', 'vehicleClass');
      initCustomDropdown('fuelTypeSelect', 'fuelTypeOptions', 'fuelType');
      initCustomDropdown('vehicleNormsSelect', 'vehicleNormsOptions', 'vehicleNorms');
      initCustomDropdown('testFeesSelect', 'testFeesOptions', 'testFees');
      initCustomDropdown('validitySelect', 'validityOptions', 'validity');
      
      function initCustomDropdown(selectId, optionsId, hiddenInputId) {
        const selectSelected = document.getElementById(selectId);
        const selectItems = document.getElementById(optionsId);
        const hiddenInput = document.getElementById(hiddenInputId);

        selectSelected.addEventListener('click', function(e) {
          e.stopPropagation();
          const isOpen = selectItems.classList.contains('show');
          selectItems.classList.toggle('show', !isOpen);
          selectSelected.classList.toggle('select-arrow-active', !isOpen);
          closeAllSelect(selectSelected);
        });

        const options = selectItems.getElementsByTagName('div');
        for (let option of options) {
          option.addEventListener('click', function(e) {
            selectSelected.innerHTML = this.innerHTML;
            selectSelected.classList.remove('select-arrow-active');
            hiddenInput.value = this.textContent;
            const sameAsSelected = selectItems.getElementsByClassName('same-as-selected');
            for (let same of sameAsSelected) {
              same.classList.remove('same-as-selected');
            }
            this.classList.add('same-as-selected');
            selectItems.classList.remove('show');
          });
        }
      }

      document.addEventListener('click', function(e) {
        if (!e.target.matches('.select-selected') && !e.target.matches('.select-items div')) {
          closeAllSelect();
        }
      });

      function closeAllSelect(elmnt) {
        const selectItems = document.getElementsByClassName('select-items');
        const selectSelected = document.getElementsByClassName('select-selected');

        for (let i = 0; i < selectSelected.length; i++) {
          if (elmnt !== selectSelected[i]) {
            selectSelected[i].classList.remove('select-arrow-active');
          }
        }

        for (let i = 0; i < selectItems.length; i++) {
          if (!elmnt || elmnt.nextElementSibling !== selectItems[i]) {
            selectItems[i].classList.remove('show');
          }
        }
      }

      // Reset form functionality
      document.getElementById('resetBtn').addEventListener('click', function() {
        document.getElementById('vehicleForm').reset();
        const selectSelected = document.getElementsByClassName('select-selected');
        for (let select of selectSelected) {
          const defaultText = select.id.replace('Select', '').replace(/([A-Z])/g, ' $1').trim();
          select.innerHTML = defaultText.charAt(0).toUpperCase() + defaultText.slice(1);
        }
        const hiddenInputs = document.querySelectorAll('input[type="hidden"]');
        for (let input of hiddenInputs) {
          input.value = '';
        }
        document.getElementById('successMessage').style.display = 'none';
        
        // Reset photo preview
        document.getElementById('photoPreview').innerHTML = '';
        document.getElementById('photoPreview').style.display = 'none';
        document.getElementById('fileName').textContent = '';
      });

      
            // Photo upload functionality
      document.getElementById('photoContainer').addEventListener('click', function() {
        document.getElementById('photo').click();
      });

      document.getElementById('photo').addEventListener('change', function(e) {
        const file = this.files[0];
        if (file) {
          const fileName = file.name;
          document.getElementById('fileName').textContent = fileName;
          
          // Display image preview
          const reader = new FileReader();
          reader.onload = function(e) {
            const preview = document.getElementById('photoPreview');
            preview.innerHTML = `<img src="${e.target.result}" alt="Vehicle Photo">`;
            preview.style.display = 'block';
          }
          reader.readAsDataURL(file);
        }
      });
      
        
    
      
    });
  </script>
</body>
</html>