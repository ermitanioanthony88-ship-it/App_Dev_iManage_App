class UserProfile {
  const UserProfile({
    required this.name,
    required this.propertyName,
    required this.role,
    this.firstName = '',
    this.lastName = '',
    this.email = '',
    this.phone = '',
    this.profilePhoto,
  });

  final String name;
  final String propertyName;
  final String role;
  final String firstName;
  final String lastName;
  final String email;
  final String phone;
  final String? profilePhoto;

  factory UserProfile.fromJson(Map<String, dynamic> json) {
    return UserProfile(
      name: '${json['name'] ?? ''}',
      propertyName: '${json['property_name'] ?? ''}',
      role: '${json['role'] ?? ''}',
      firstName: '${json['first_name'] ?? ''}',
      lastName: '${json['last_name'] ?? ''}',
      email: '${json['email'] ?? ''}',
      phone: '${json['phone'] ?? ''}',
      profilePhoto: json['profile_photo'] is String
          ? json['profile_photo'] as String
          : null,
    );
  }
}
