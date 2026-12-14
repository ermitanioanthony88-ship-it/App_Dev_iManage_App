class UserProfile {
  const UserProfile({
    required this.name,
    required this.propertyName,
    required this.role,
  });

  final String name;
  final String propertyName;
  final String role;

  factory UserProfile.fromJson(Map<String, dynamic> json) {
    return UserProfile(
      name: '${json['name'] ?? ''}',
      propertyName: '${json['property_name'] ?? ''}',
      role: '${json['role'] ?? ''}',
    );
  }
}
