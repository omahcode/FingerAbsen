class StudentModel {
  final int id;
  final String nis;
  final String name;
  final String className;
  final String? majorName;
  final String? photoUrl;
  final int streak;

  StudentModel({
    required this.id,
    required this.nis,
    required this.name,
    required this.className,
    this.majorName,
    this.photoUrl,
    this.streak = 0,
  });

  factory StudentModel.fromJson(Map<String, dynamic> json) {
    return StudentModel(
      id: json['id'] is int ? json['id'] : int.tryParse(json['id'].toString()) ?? 0,
      nis: json['nis']?.toString() ?? '',
      name: json['name']?.toString() ?? '',
      className: json['class_name']?.toString() ?? json['class']?.toString() ?? '-',
      majorName: json['major_name']?.toString(),
      photoUrl: json['photo_url']?.toString(),
      streak: json['streak'] is int ? json['streak'] : int.tryParse(json['streak']?.toString() ?? '0') ?? 0,
    );
  }

  Map<String, dynamic> toJson() => {
    'id': id,
    'nis': nis,
    'name': name,
    'class_name': className,
    'major_name': majorName,
    'photo_url': photoUrl,
    'streak': streak,
  };
}
