// ===== Database Simulation (in-memory) =====
        let registeredUsers = JSON.parse(localStorage.getItem('registeredUsers') || '[]');
        let editingMemberIndex = -1;

        // ===== Password Toggle =====
        function togglePassword() {
            const pwd = document.getElementById('password');
            const icon = document.getElementById('eyeIcon');
            if (pwd.type === 'password') {
                pwd.type = 'text';
                icon.innerHTML = '<path d="M12 7c2.76 0 5 2.24 5 5 0 .65-.13 1.26-.36 1.83l2.92 2.92c1.51-1.26 2.7-2.89 3.43-4.75-1.73-4.39-6-7.5-11-7.5-1.4 0-2.74.25-3.98.7l2.16 2.16C10.74 7.13 11.35 7 12 7zM2 4.27l2.28 2.28.46.46C3.08 8.3 1.78 10.02 1 12c1.73 4.39 6 7.5 11 7.5 1.55 0 3.03-.3 4.38-.84l.42.42L19.73 22 21 20.73 3.27 3 2 4.27zM7.53 9.8l1.55 1.55c-.05.21-.08.43-.08.65 0 1.66 1.34 3 3 3 .22 0 .44-.03.65-.08l1.55 1.55c-.67.33-1.41.53-2.2.53-2.76 0-5-2.24-5-5 0-.79.2-1.53.53-2.2zm4.31-.78l3.15 3.15.02-.16c0-1.66-1.34-3-3-3l-.17.01z"/>';
            } else {
                pwd.type = 'password';
                icon.innerHTML = '<path d="M12 4.5C7 4.5 2.73 7.61 1 12c1.73 4.39 6 7.5 11 7.5s9.27-3.11 11-7.5c-1.73-4.39-6-7.5-11-7.5zM12 17c-2.76 0-5-2.24-5-5s2.24-5 5-5 5 2.24 5 5-2.24 5-5 5zm0-8c-1.66 0-3 1.34-3 3s1.34 3 3 3 3-1.34 3-3-1.34-3-3-3z"/>';
            }
        }

        // ===== Only numbers for national ID =====
        document.getElementById('nationalId').addEventListener('input', function(e) {
            this.value = this.value.replace(/[^0-9]/g, '');
        });

        // ===== Generate Member Cards =====
        function generateMemberCards() {
            const count = Math.min(20, Math.max(0, parseInt(document.getElementById('familyCount').value) || 0));
            document.getElementById('familyCount').value = count;
            const container = document.getElementById('membersContainer');
            container.innerHTML = '';

            if (count <= 0) {
                container.innerHTML = '<p style="color: rgba(255,255,255,0.3); text-align: center; padding: 20px;">ظ„ظ… ظٹطھظ… ط¥ط¶ط§ظپط© ط£ظٹ ظپط±ط¯ ظ…ظ† ط§ظ„ط£ط³ط±ط©</p>';
                return;
            }

            for (let i = 0; i < count; i++) {
                const card = document.createElement('div');
                card.className = 'member-card';
                card.id = `member-card-${i}`;
                card.innerHTML = `
                    <div class="member-card-header">
                        <span class="member-number">ظپط±ط¯ ${i + 1}</span>
                        <div class="member-card-actions">
                            <button type="button" class="btn-edit" onclick="editMember(${i})">
                                <svg viewBox="0 0 24 24"><path d="M3 17.25V21h3.75L17.81 9.94l-3.75-3.75L3 17.25zM20.71 7.04c.39-.39.39-1.02 0-1.41l-2.34-2.34c-.39-.39-1.02-.39-1.41 0l-1.83 1.83 3.75 3.75 1.83-1.83z"/></svg>
                                طھط¹ط¯ظٹظ„
                            </button>
                            <button type="button" class="btn-delete" onclick="deleteMember(${i})">
                                <svg viewBox="0 0 24 24"><path d="M6 19c0 1.1.9 2 2 2h8c1.1 0 2-.9 2-2V7H6v12zM19 4h-3.5l-1-1h-5l-1 1H5v2h14V4z"/></svg>
                                ط­ط°ظپ
                            </button>
                        </div>
                    </div>
                    <div class="member-card-grid">
                        <div class="form-group">
                            <label>ط§ط³ظ… ظپط±ط¯ ط§ظ„ط£ط³ط±ط©</label>
                            <input type="text" id="member-name-${i}" name="family_name[]" form="registrationForm" placeholder="ط§ط³ظ… ظپط±ط¯ ط§ظ„ط£ط³ط±ط©" maxlength="255" required readonly>
                        </div>
                        <div class="form-group">
                            <label>ط±ظ‚ظ… ط§ظ„ظ‡ظˆظٹط©</label>
                            <input type="text" id="member-id-${i}" name="family_id[]" form="registrationForm" placeholder="ط±ظ‚ظ… ط§ظ„ظ‡ظˆظٹط©" maxlength="9" inputmode="numeric" required readonly>
                        </div>
                    </div>
                `;
                container.appendChild(card);

                // Allow only numbers for member ID
                document.getElementById(`member-id-${i}`).addEventListener('input', function() {
                    this.value = this.value.replace(/[^0-9]/g, '');
                });
            }
        }

        // ===== Edit Member =====
        function editMember(index) {
            const fields = [
                document.getElementById(`member-name-${index}`),
                document.getElementById(`member-id-${index}`)
            ];
            const isReadOnly = fields[0].readOnly;
            fields.forEach(field => field.readOnly = !isReadOnly);
            document.querySelector(`#member-card-${index} .btn-edit`).textContent = isReadOnly ? '\u062d\u0641\u0638' : '\u062a\u0639\u062f\u064a\u0644';
        }
        // ===== Delete Member =====
        function deleteMember(index) {
            const card = document.getElementById(`member-card-${index}`);
            if (card) {
                card.style.animation = 'fadeIn 0.3s ease reverse';
                setTimeout(() => {
                    card.remove();
                    // Re-index remaining cards
                    reindexMembers();
                }, 300);
            }
        }

        function reindexMembers() {
            const container = document.getElementById('membersContainer');
            const cards = container.querySelectorAll('.member-card');
            cards.forEach((card, i) => {
                card.querySelector('.member-number').textContent = `ظپط±ط¯ ${i + 1}`;
                // Update IDs and onclick handlers
                const editBtn = card.querySelector('.btn-edit');
                const deleteBtn = card.querySelector('.btn-delete');
                editBtn.setAttribute('onclick', `editMember(${i})`);
                deleteBtn.setAttribute('onclick', `deleteMember(${i})`);
            });
            document.getElementById('familyCount').value = cards.length;
        }

        // ===== Check if ID exists in system =====
        function checkIdExists(id) {
            return registeredUsers.find(user => user.nationalId === id);
        }

        // ===== Check if username exists =====
        function checkUsernameExists(username) {
            return registeredUsers.find(user => user.username && user.username.toLowerCase() === username.toLowerCase());
        }

        function checkMemberIdExists(id, excludeMainId) {
            return registeredUsers.find(user => {
                if (user.nationalId === id) return true;
                if (user.familyMembers) {
                    return user.familyMembers.some(m => m.id === id);
                }
                return false;
            });
        }

        // ===== Validate Main Form =====
        function validateMainForm() {
            let isValid = true;
            const fields = [
                { id: 'username', errorId: 'usernameError', msg: 'ظٹط±ط¬ظ‰ ط¥ط¯ط®ط§ظ„ ط§ظ„ط§ط³ظ… ط§ظ„ظƒط§ظ…ظ„', validate: (v) => v.length >= 3 && /^[a-zA-Z0-9_\u0600-\u06FF ]+$/.test(v) },
                { id: 'nationalId', errorId: 'nationalIdError', msg: 'ط±ظ‚ظ… ط§ظ„ظ‡ظˆظٹط© ظٹط¬ط¨ ط£ظ† ظٹطھظƒظˆظ† ظ…ظ† 9 ط£ط±ظ‚ط§ظ…', validate: (v) => /^[0-9]{9}$/.test(v) },
                { id: 'nationality', errorId: 'nationalityError', msg: 'ظٹط±ط¬ظ‰ ط§ط®طھظٹط§ط± ط§ظ„ط¬ظ†ط³ظٹط©', validate: (v) => v.length > 0 },
                { id: 'birthDate', errorId: 'birthDateError', msg: 'ظٹط±ط¬ظ‰ ط¥ط¯ط®ط§ظ„ طھط§ط±ظٹط® ط§ظ„ظ…ظٹظ„ط§ط¯', validate: (v) => v.length > 0 },
                { id: 'gender', errorId: 'genderError', msg: 'ظٹط±ط¬ظ‰ ط§ط®طھظٹط§ط± ط§ظ„ط¬ظ†ط³', validate: (v) => v.length > 0 },
                { id: 'maritalStatus', errorId: 'maritalStatusError', msg: 'ظٹط±ط¬ظ‰ ط§ط®طھظٹط§ط± ط§ظ„ط­ط§ظ„ط© ط§ظ„ط§ط¬طھظ…ط§ط¹ظٹط©', validate: (v) => v.length > 0 },
                { id: 'displacementLocation', errorId: 'displacementLocationError', msg: 'ظٹط±ط¬ظ‰ ط¥ط¯ط®ط§ظ„ ظ…ظƒط§ظ† ط§ظ„ظ†ط²ظˆط­', validate: (v) => v.length > 0 },
                { id: 'previousResidence', errorId: 'previousResidenceError', msg: 'ظٹط±ط¬ظ‰ ط¥ط¯ط®ط§ظ„ ط§ظ„ط³ظƒظ† ط§ظ„ط³ط§ط¨ظ‚', validate: (v) => v.length > 0 },
                { id: 'phone', errorId: 'phoneError', msg: 'ظٹط±ط¬ظ‰ ط¥ط¯ط®ط§ظ„ ط±ظ‚ظ… ظ‡ط§طھظپ طµط­ظٹط­', validate: (v) => /^[0-9+]{8,15}$/.test(v) },
                { id: 'email', errorId: 'emailError', msg: 'ظٹط±ط¬ظ‰ ط¥ط¯ط®ط§ظ„ ط¨ط±ظٹط¯ ط¥ظ„ظƒطھط±ظˆظ†ظٹ طµط­ظٹط­', validate: (v) => /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(v) },
                { id: 'password', errorId: 'passwordError', msg: 'ظƒظ„ظ…ط© ط§ظ„ظ…ط±ظˆط± ظٹط¬ط¨ ط£ظ„ط§ طھظ‚ظ„ ط¹ظ† 8 ط£ط­ط±ظپ', validate: (v) => v.length >= 8 && v.length <= 72 }
            ];

            fields.forEach(field => {
                const input = document.getElementById(field.id);
                const error = document.getElementById(field.errorId);
                let value = input.value.trim();
                let fieldValid = true;

                if (!value) {
                    fieldValid = false;
                } else if (field.validate && !field.validate(value)) {
                    fieldValid = false;
                }

                if (!fieldValid) {
                    input.classList.add('error');
                    input.classList.remove('success');
                    error.querySelector('span').textContent = field.msg;
                    error.classList.add('show');
                    isValid = false;
                } else {
                    input.classList.remove('error');
                    input.classList.add('success');
                    error.classList.remove('show');
                }
            });

            return isValid;
        }

        // ===== Submit Registration =====
        function submitRegistration() {
            if (!validateMainForm()) return;
            document.getElementById('registrationForm').requestSubmit();
        }

        // ===== Complete Registration =====
        function completeRegistration(familyMembers) {
            document.getElementById('registrationForm').requestSubmit();
        }

        // ===== Close Username Modal =====
        function closeUsernameModal() {
            document.getElementById('duplicateUsernameModal').classList.remove('active');
            document.getElementById('username').focus();
            document.getElementById('username').select();
        }

        // ===== Handle Duplicate ID =====
        function handleDuplicate(action) {
            const nationalId = document.getElementById('nationalId').value.trim();

            if (action === 'delete') {
                // Remove the user from registeredUsers
                registeredUsers = registeredUsers.filter(u => u.nationalId !== nationalId);
                localStorage.setItem('registeredUsers', JSON.stringify(registeredUsers));
                document.getElementById('duplicateIdModal').classList.remove('active');
                // Proceed with registration
                const familyCount = parseInt(document.getElementById('familyCount').value) || 0;
                const familyMembers = [];
                for (let i = 0; i < familyCount; i++) {
                    const memberId = document.getElementById(`member-id-${i}`)?.value.trim();
                    if (memberId) {
                        familyMembers.push({
                            id: memberId,
                            birthDate: document.getElementById(`member-birth-${i}`)?.value,
                            gender: document.getElementById(`member-gender-${i}`)?.value
                        });
                    }
                }
                completeRegistration(familyMembers);
            } else if (action === 'modify') {
                document.getElementById('duplicateIdModal').classList.remove('active');
                // Focus on the ID field for editing
                document.getElementById('nationalId').focus();
                document.getElementById('nationalId').select();
            } else {
                document.getElementById('duplicateIdModal').classList.remove('active');
            }
        }

        // ===== Handle Family Duplicate ID =====
        function handleFamilyDuplicate(action) {
            const duplicateId = document.getElementById('familyDuplicateIdDisplay').textContent;

            if (action === 'delete') {
                // Remove from all users' family members
                registeredUsers.forEach(user => {
                    if (user.familyMembers) {
                        user.familyMembers = user.familyMembers.filter(m => m.id !== duplicateId);
                    }
                });
                localStorage.setItem('registeredUsers', JSON.stringify(registeredUsers));
                document.getElementById('familyDuplicateModal').classList.remove('active');
                // Re-submit
                const familyCount = parseInt(document.getElementById('familyCount').value) || 0;
                const familyMembers = [];
                for (let i = 0; i < familyCount; i++) {
                    const memberId = document.getElementById(`member-id-${i}`)?.value.trim();
                    if (memberId && memberId !== duplicateId) {
                        familyMembers.push({
                            id: memberId,
                            birthDate: document.getElementById(`member-birth-${i}`)?.value,
                            gender: document.getElementById(`member-gender-${i}`)?.value
                        });
                    }
                }
                completeRegistration(familyMembers);
            } else if (action === 'modify') {
                document.getElementById('familyDuplicateModal').classList.remove('active');
            } else {
                document.getElementById('familyDuplicateModal').classList.remove('active');
            }
        }

        // ===== Go to Login =====
        function goToLogin() {
            document.getElementById('successModal').classList.remove('active');

            // ===== ط¶ط¹ ظ…ط³ط§ط± طµظپط­ط© طھط³ط¬ظٹظ„ ط§ظ„ط¯ط®ظˆظ„ ظ‡ظ†ط§ =====
             window.location.href = 'login.php';
            
            // alert('ط³ظٹطھظ… طھط­ظˆظٹظ„ظƒ ط¥ظ„ظ‰ طµظپط­ط© طھط³ط¬ظٹظ„ ط§ظ„ط¯ط®ظˆظ„\n(ط¶ط¹ ط§ظ„ظ…ط³ط§ط± ط§ظ„طµط­ظٹط­ ظپظٹ ط§ظ„ط¯ط§ظ„ط© goToLogin)');

            // ظ…ط«ط§ظ„:
            // window.location.href = '/pages/login.html';
        }

        // ===== Remove error class on input =====
        document.querySelectorAll('input, select').forEach(el => {
            el.addEventListener('input', function() {
                this.classList.remove('error');
                const errorDiv = this.closest('.form-group')?.querySelector('.error-message');
                if (errorDiv) errorDiv.classList.remove('show');
            });
            el.addEventListener('change', function() {
                this.classList.remove('error');
                const errorDiv = this.closest('.form-group')?.querySelector('.error-message');
                if (errorDiv) errorDiv.classList.remove('show');
            });
        });

document.addEventListener('DOMContentLoaded', function(){
  const f=document.getElementById('registrationForm');
  if(f){ f.method='POST'; f.action='register.php'; }
  const map={username:'full_name', nationalId:'national_id', displacementLocation:'zone', phone:'phone', password:'password'};
  for(const id in map){ const el=document.getElementById(id); if(el) el.name=map[id]; }
});