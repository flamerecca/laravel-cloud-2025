<!DOCTYPE html>
<html lang="zh-Hant">
    <body>
        <p>課程：{{ $inquiry->course->label() }}</p>
        <p>姓名：{{ $inquiry->name }}</p>
        <p>Email：{{ $inquiry->email }}</p>
        <p>想學什麼、目前程度：</p>
        <p style="white-space: pre-wrap;">{{ $inquiry->message }}</p>
    </body>
</html>
